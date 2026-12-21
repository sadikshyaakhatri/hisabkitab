<?php

declare(strict_types=1);

namespace App\Domain\Budgets\Services;

use App\Domain\Budgets\DTOs\BudgetProgress;
use App\Domain\Budgets\Models\Budget;
use App\Domain\Budgets\Repositories\BudgetRepository;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Repositories\TransactionRepository;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Support\Collection;

final readonly class BudgetService
{
    public function __construct(
        private BudgetRepository $budgets,
        private TransactionRepository $transactions,
    ) {
    }

    public function overallFor(User $user, int $year, int $month): ?Budget
    {
        return $this->budgets->findOverall($user, $year, $month);
    }

    /** @return Collection<int, Budget> */
    public function categoryBudgetsFor(User $user, int $year, int $month): Collection
    {
        return $this->budgets->categoryBudgets($user, $year, $month);
    }

    public function setOverall(User $user, int $year, int $month, float $amount): Budget
    {
        return $this->budgets->setOverall($user, $year, $month, $amount);
    }

    public function setForCategory(User $user, int $year, int $month, TransactionCategory $category, float $amount): Budget
    {
        return $this->budgets->setForCategory($user, $year, $month, $category, $amount);
    }

    public function removeForCategory(User $user, int $year, int $month, TransactionCategory $category): void
    {
        $this->budgets->removeForCategory($user, $year, $month, $category);
    }

    /** Overall budget progress for a Nepali month, or null when none is set. */
    public function overallProgress(User $user, int $year, int $month): ?BudgetProgress
    {
        $budget = $this->budgets->findOverall($user, $year, $month);

        if ($budget === null) {
            return null;
        }

        return new BudgetProgress(
            limit: (float) $budget->amount,
            spent: array_sum($this->spendingByCategory($user, $year, $month)),
        );
    }

    /**
     * Progress for each category budget set in the month.
     *
     * @return array<int, BudgetProgress>
     */
    public function categoryProgress(User $user, int $year, int $month): array
    {
        $budgets = $this->budgets->categoryBudgets($user, $year, $month);

        if ($budgets->isEmpty()) {
            return [];
        }

        $spending = $this->spendingByCategory($user, $year, $month);

        return $budgets
            ->map(static fn (Budget $budget): BudgetProgress => new BudgetProgress(
                limit: (float) $budget->amount,
                spent: $spending[$budget->category->value] ?? 0.0,
                category: $budget->category,
            ))
            ->all();
    }

    /** @return array<string, float> */
    private function spendingByCategory(User $user, int $year, int $month): array
    {
        $start = new NepaliDate($year, $month, 1);

        return $this->transactions->spendingByCategory(
            $user,
            $start->toAd()->format('Y-m-d'),
            $start->endOfMonth()->toAd()->format('Y-m-d'),
        );
    }
}
