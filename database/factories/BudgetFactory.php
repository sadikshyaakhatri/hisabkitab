<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Budgets\Models\Budget;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Budget>
 */
final class BudgetFactory extends Factory
{
    protected $model = Budget::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $today = NepaliDate::today();

        return [
            'user_id' => User::factory(),
            'year' => $today->year,
            'month' => $today->month,
            'category' => null,
            'amount' => $this->faker->numberBetween(10000, 50000),
        ];
    }

    public function forCategory(TransactionCategory $category): self
    {
        return $this->state(fn (): array => ['category' => $category->value]);
    }
}
