<?php

declare(strict_types=1);

namespace App\Domain\Goals\Services;

use App\Domain\Goals\DTOs\GoalData;
use App\Domain\Goals\DTOs\GoalProgress;
use App\Domain\Goals\Models\SavingsGoal;
use App\Domain\Goals\Repositories\GoalRepository;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Support\Collection;

/**
 * Saving towards a dated target — a festival, a wedding, a trip.
 *
 * Nepali festival dates are set by the lunar calendar and published each
 * year, so the app does not try to work them out. The user picks the date;
 * what the app contributes is the arithmetic that turns one large cost into
 * a monthly one, and a countdown.
 */
final readonly class GoalService
{
    /** Names offered as one-tap fills when naming a goal. */
    public const SUGGESTED_NAMES = [
        'Dashain' => 'Usually falls in Asoj or Kartik',
        'Tihar' => 'About two weeks after Dashain',
        'Teej' => 'Usually in Bhadra',
        'Chhath' => 'A few days after Tihar',
        'Wedding' => 'Whenever the date is fixed',
        'New year' => 'Baisakh 1',
    ];

    public function __construct(private GoalRepository $goals)
    {
    }

    /** @return Collection<int, SavingsGoal> */
    public function listFor(User $user): Collection
    {
        return $this->goals->allFor($user);
    }

    /**
     * Every goal with its months-left arithmetic worked out.
     *
     * @return array<int, GoalProgress>
     */
    public function progressFor(User $user, ?NepaliDate $today = null): array
    {
        $today ??= NepaliDate::today();

        return $this->listFor($user)
            ->map(static fn (SavingsGoal $goal): GoalProgress => GoalProgress::for($goal, $today))
            ->all();
    }

    /**
     * Goals still worth showing on the dashboard: not yet reached, and not
     * long past their date.
     *
     * @return array<int, GoalProgress>
     */
    public function activeProgressFor(User $user, ?NepaliDate $today = null): array
    {
        return array_values(array_filter(
            $this->progressFor($user, $today),
            static fn (GoalProgress $p): bool => ! $p->goal->isReached() && ! $p->hasPassed(),
        ));
    }

    public function create(User $user, GoalData $data): SavingsGoal
    {
        return $this->goals->create($user, $data);
    }

    public function contribute(SavingsGoal $goal, float $amount, ?NepaliDate $date = null): SavingsGoal
    {
        return $this->goals->addContribution($goal, $amount, $date ?? NepaliDate::today());
    }

    public function delete(SavingsGoal $goal): void
    {
        $this->goals->delete($goal);
    }
}
