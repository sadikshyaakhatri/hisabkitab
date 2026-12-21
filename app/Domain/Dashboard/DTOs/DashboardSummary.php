<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\DTOs;

use App\Domain\Budgets\DTOs\BudgetProgress;
use App\Domain\Debts\DTOs\DebtSummary;
use App\Domain\Goals\DTOs\GoalProgress;
use App\Domain\Recurring\DTOs\DueRule;
use App\Domain\Transactions\DTOs\QuickAddSuggestion;
use App\Domain\Transactions\Models\Transaction;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Support\Collection;

/**
 * Everything the dashboard needs, assembled in one pass.
 */
final readonly class DashboardSummary
{
    /**
     * @param  Collection<int, Transaction>  $recentTransactions
     * @param  array<int, CategorySlice>  $spendingBreakdown
     * @param  array<int, QuickAddSuggestion>  $quickAdds
     * @param  array<int, DueRule>  $dueRules
     * @param  array<int, GoalProgress>  $goals
     */
    public function __construct(
        public float $totalIncome,
        public float $totalExpenses,
        public float $thisMonthSpending,
        public NepaliDate $today,
        public Collection $recentTransactions,
        public array $spendingBreakdown,
        public ?BudgetProgress $budgetProgress,
        public array $quickAdds,
        public ?SafeToSpend $safeToSpend,
        public array $dueRules,
        public Streak $streak,
        public ?MonthResult $lastMonthWin,
        public DebtSummary $debts,
        public array $goals,
        public ?PeriodChange $incomeChange = null,
        public ?PeriodChange $expenseChange = null,
    ) {
    }

    public function balance(): float
    {
        return $this->totalIncome - $this->totalExpenses;
    }

    public function hasHealthyBalance(): bool
    {
        return $this->balance() >= 0.0;
    }

    public function hasTransactions(): bool
    {
        return $this->recentTransactions->isNotEmpty();
    }

    public function hasSpendingBreakdown(): bool
    {
        return $this->spendingBreakdown !== [];
    }

    public function hasQuickAdds(): bool
    {
        return $this->quickAdds !== [];
    }

    public function hasDueRules(): bool
    {
        return $this->dueRules !== [];
    }

    public function hasGoals(): bool
    {
        return $this->goals !== [];
    }

    /** True when there is a genuine win worth putting on the page. */
    public function hasEncouragement(): bool
    {
        return $this->streak->isWorthShowing() || $this->lastMonthWin !== null;
    }

    /** Never recorded anything at all — an invite to start beats no message. */
    public function isFirstTimeUser(): bool
    {
        return ! $this->hasTransactions();
    }
}
