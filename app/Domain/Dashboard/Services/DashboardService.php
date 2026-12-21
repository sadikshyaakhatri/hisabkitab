<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Services;

use App\Domain\Budgets\DTOs\BudgetProgress;
use App\Domain\Budgets\Services\BudgetService;
use App\Domain\Dashboard\DTOs\CategorySlice;
use App\Domain\Dashboard\DTOs\DashboardSummary;
use App\Domain\Dashboard\DTOs\PeriodChange;
use App\Domain\Dashboard\DTOs\SafeToSpend;
use App\Domain\Debts\Services\DebtService;
use App\Domain\Goals\Services\GoalService;
use App\Domain\Recurring\Services\RecurringService;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Domain\Transactions\Repositories\TransactionRepository;
use App\Domain\Transactions\Services\QuickAddService;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;

final readonly class DashboardService
{
    private const BREAKDOWN_LIMIT = 6;

    public function __construct(
        private TransactionRepository $transactions,
        private BudgetService $budgets,
        private QuickAddService $quickAdd,
        private RecurringService $recurring,
        private EncouragementService $encouragement,
        private DebtService $debts,
        private GoalService $goals,
    ) {
    }

    public function summaryFor(User $user): DashboardSummary
    {
        $today = NepaliDate::today();
        $monthStart = $today->startOfMonth();

        $spendingByCategory = $this->transactions->spendingByCategory(
            $user,
            $monthStart->toAd()->format('Y-m-d'),
            $monthStart->endOfMonth()->toAd()->format('Y-m-d'),
        );

        $budgetProgress = $this->budgets->overallProgress($user, $today->year, $today->month);

        $thisMonthTotals = $this->transactions->totalsByTypeBetween(
            $user,
            $monthStart->toAd()->format('Y-m-d'),
            $monthStart->endOfMonth()->toAd()->format('Y-m-d'),
        );

        $lastMonth = $today->previousMonth()->startOfMonth();
        $lastMonthTotals = $this->transactions->totalsByTypeBetween(
            $user,
            $lastMonth->toAd()->format('Y-m-d'),
            $lastMonth->endOfMonth()->toAd()->format('Y-m-d'),
        );

        return new DashboardSummary(
            totalIncome: $thisMonthTotals[TransactionType::Income->value] ?? 0.0,
            totalExpenses: $thisMonthTotals[TransactionType::Expense->value] ?? 0.0,
            thisMonthSpending: array_sum($spendingByCategory),
            today: $today,
            recentTransactions: $this->transactions->recentFor($user, 6),
            spendingBreakdown: $this->buildBreakdown($spendingByCategory),
            budgetProgress: $budgetProgress,
            quickAdds: $this->quickAdd->suggestionsFor($user),
            safeToSpend: $this->buildSafeToSpend($budgetProgress, $today),
            dueRules: $this->recurring->dueFor($user, $today),
            streak: $this->encouragement->streakFor($user, $today),
            lastMonthWin: $this->encouragement->lastMonthWinFor($user, $today),
            debts: $this->debts->summaryFor($user),
            goals: $this->goals->activeProgressFor($user, $today),
            incomeChange: $this->buildChange(
                $thisMonthTotals[TransactionType::Income->value] ?? 0.0,
                $lastMonthTotals[TransactionType::Income->value] ?? 0.0,
            ),
            expenseChange: $this->buildChange(
                $thisMonthTotals[TransactionType::Expense->value] ?? 0.0,
                $lastMonthTotals[TransactionType::Expense->value] ?? 0.0,
            ),
        );
    }

    /** Null when last month has nothing to measure against. */
    private function buildChange(float $current, float $previous): ?PeriodChange
    {
        if ($previous <= 0.0) {
            return null;
        }

        return new PeriodChange(round(($current - $previous) / $previous * 100, 1));
    }

    /** Only meaningful once a monthly budget exists to divide up. */
    private function buildSafeToSpend(?BudgetProgress $progress, NepaliDate $today): ?SafeToSpend
    {
        if ($progress === null) {
            return null;
        }

        return new SafeToSpend(
            budgetRemaining: $progress->remaining(),
            daysRemaining: $today->daysRemainingInMonth(),
        );
    }

    /**
     * @param  array<string, float>  $spendingByCategory
     * @return array<int, CategorySlice>
     */
    private function buildBreakdown(array $spendingByCategory): array
    {
        $total = array_sum($spendingByCategory);

        if ($total <= 0.0) {
            return [];
        }

        arsort($spendingByCategory);

        $slices = [];

        foreach (array_slice($spendingByCategory, 0, self::BREAKDOWN_LIMIT, true) as $category => $amount) {
            $slices[] = new CategorySlice(
                category: TransactionCategory::from($category),
                amount: $amount,
                percentage: round($amount / $total * 100, 1),
            );
        }

        return $slices;
    }
}
