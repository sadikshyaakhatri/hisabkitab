<?php

declare(strict_types=1);

namespace App\Domain\Budgets\Repositories;

use App\Domain\Budgets\Models\Budget;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class EloquentBudgetRepository implements BudgetRepository
{
    public function findOverall(User $user, int $year, int $month): ?Budget
    {
        return $this->scopedQuery($user)->forMonth($year, $month)->whereNull('category')->first();
    }

    public function categoryBudgets(User $user, int $year, int $month): Collection
    {
        return $this->scopedQuery($user)->forMonth($year, $month)->whereNotNull('category')->get();
    }

    public function setOverall(User $user, int $year, int $month, float $amount): Budget
    {
        return Budget::query()->updateOrCreate(
            [...$this->ownerAttributes($user), 'year' => $year, 'month' => $month, 'category' => null],
            ['amount' => $amount, 'user_id' => $user->id],
        );
    }

    public function setForCategory(User $user, int $year, int $month, TransactionCategory $category, float $amount): Budget
    {
        return Budget::query()->updateOrCreate(
            [...$this->ownerAttributes($user), 'year' => $year, 'month' => $month, 'category' => $category->value],
            ['amount' => $amount, 'user_id' => $user->id],
        );
    }

    public function removeOverall(User $user, int $year, int $month): void
    {
        $this->scopedQuery($user)->forMonth($year, $month)->whereNull('category')->delete();
    }

    public function removeForCategory(User $user, int $year, int $month, TransactionCategory $category): void
    {
        $this->scopedQuery($user)->forMonth($year, $month)->where('category', $category->value)->delete();
    }

    /** @return Builder<Budget> */
    private function scopedQuery(User $user): Builder
    {
        return Budget::query()->visibleTo($user);
    }

    /**
     * The lookup half of a budget's identity: which household shares it, or
     * which lone user it belongs to. Kept separate from the `user_id` that
     * `setOverall`/`setForCategory` stamp into `$values` — that one just
     * records who last touched it, and must never be part of the match, or
     * two household members editing the same month would create two rows.
     *
     * @return array<string, int|null>
     */
    private function ownerAttributes(User $user): array
    {
        return $user->household_id !== null
            ? ['household_id' => $user->household_id]
            : ['user_id' => $user->id, 'household_id' => null];
    }
}
