<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Services;

use App\Domain\Budgets\Repositories\BudgetRepository;
use App\Domain\Dashboard\DTOs\MonthResult;
use App\Domain\Dashboard\DTOs\Streak;
use App\Domain\Transactions\Repositories\TransactionRepository;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use DateTimeImmutable;

/**
 * The small, earned wins: a run of days logged, and a month that finished
 * under budget.
 *
 * Both are worked out from records the user already has — nothing is stored,
 * so there is no separate state to drift out of step with the ledger. Only
 * genuine wins are returned; praise for nothing reads as noise.
 */
final readonly class EncouragementService
{
    /** Far enough back to cover any realistic run without scanning everything. */
    private const STREAK_LOOKBACK_DAYS = 400;

    public function __construct(
        private TransactionRepository $transactions,
        private BudgetRepository $budgets,
    ) {
    }

    public function streakFor(User $user, ?NepaliDate $today = null): Streak
    {
        $today ??= NepaliDate::today();
        $todayAd = $today->toAd();

        $logged = array_flip($this->transactions->loggedDatesSince(
            $user,
            $todayAd->modify('-' . self::STREAK_LOOKBACK_DAYS . ' days')->format('Y-m-d'),
        ));

        $loggedToday = isset($logged[$todayAd->format('Y-m-d')]);
        $yesterdayAd = $todayAd->modify('-1 day');

        // A streak may end today or yesterday; before the first entry of the
        // day, yesterday's run is still standing.
        if ($loggedToday || isset($logged[$yesterdayAd->format('Y-m-d')])) {
            $cursor = $loggedToday ? $todayAd : $yesterdayAd;

            return new Streak(
                days: $this->countBackwardWithOneGrace($logged, $cursor),
                loggedToday: $loggedToday,
            );
        }

        // Neither today nor yesterday — but one skipped day is forgiven.
        // If the day before that was logged, the run is paused, not over:
        // logging again today bridges the gap and restores it in full.
        $dayBeforeGap = $yesterdayAd->modify('-1 day');

        if (isset($logged[$dayBeforeGap->format('Y-m-d')])) {
            $frozenDays = $this->countBackwardWithOneGrace($logged, $dayBeforeGap);

            if ($frozenDays >= 2) {
                return new Streak(days: $frozenDays, loggedToday: false, atRisk: true);
            }
        }

        // Two or more days missed in a row: the run is genuinely over.
        return new Streak(days: 0, loggedToday: false);
    }

    /**
     * Counts the consecutive logged days backward from `$start` (which must
     * itself be logged), forgiving exactly one single-day gap along the way.
     * A second gap — of any size — ends the count.
     *
     * @param  array<string, int>  $logged
     */
    private function countBackwardWithOneGrace(array $logged, DateTimeImmutable $start): int
    {
        $days = 0;
        $cursor = $start;

        while (isset($logged[$cursor->format('Y-m-d')])) {
            $days++;
            $cursor = $cursor->modify('-1 day');
        }

        // Hit a gap: spend the one grace skip and see if the run picks back
        // up on the other side of it. If that day is missing too, the second
        // loop below simply adds nothing — two gaps in a row aren't forgiven.
        $cursor = $cursor->modify('-1 day');

        while (isset($logged[$cursor->format('Y-m-d')])) {
            $days++;
            $cursor = $cursor->modify('-1 day');
        }

        return $days;
    }

    /** Last Nepali month's result, but only when it came in under budget. */
    public function lastMonthWinFor(User $user, ?NepaliDate $today = null): ?MonthResult
    {
        $today ??= NepaliDate::today();
        $lastMonth = $today->previousMonth();

        $budget = $this->budgets->findOverall($user, $lastMonth->year, $lastMonth->month);

        if ($budget === null) {
            return null;
        }

        $spent = array_sum($this->transactions->spendingByCategory(
            $user,
            $lastMonth->toAd()->format('Y-m-d'),
            $lastMonth->endOfMonth()->toAd()->format('Y-m-d'),
        ));

        $result = new MonthResult(
            month: $lastMonth,
            limit: (float) $budget->amount,
            spent: $spent,
        );

        return $result->wasUnderBudget() ? $result : null;
    }
}
