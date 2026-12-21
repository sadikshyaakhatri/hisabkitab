<?php

declare(strict_types=1);

namespace App\Domain\Budgets\Repositories;

use App\Domain\Budgets\Models\Budget;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Models\User;
use Illuminate\Support\Collection;

interface BudgetRepository
{
    public function findOverall(User $user, int $year, int $month): ?Budget;

    /** @return Collection<int, Budget> Category budgets for the month. */
    public function categoryBudgets(User $user, int $year, int $month): Collection;

    public function setOverall(User $user, int $year, int $month, float $amount): Budget;

    public function setForCategory(User $user, int $year, int $month, TransactionCategory $category, float $amount): Budget;

    public function removeOverall(User $user, int $year, int $month): void;

    public function removeForCategory(User $user, int $year, int $month, TransactionCategory $category): void;
}
