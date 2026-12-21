<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Domain\Transactions\Models\Transaction;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
final class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $type = $this->faker->randomElement(TransactionType::cases());
        $nepaliDate = NepaliDate::today();

        return [
            'user_id' => User::factory(),
            'type' => $type->value,
            'amount' => $this->faker->numberBetween(100, 20000),
            'category' => $this->faker->randomElement(TransactionCategory::forType($type))->value,
            'description' => $this->faker->optional()->sentence(3),
            'nepali_date' => $nepaliDate->toStorageString(),
            'english_date' => $nepaliDate->toAd()->format('Y-m-d'),
        ];
    }

    public function income(): self
    {
        return $this->state(fn (): array => [
            'type' => TransactionType::Income->value,
            'category' => $this->faker->randomElement(TransactionCategory::forType(TransactionType::Income))->value,
        ]);
    }

    public function expense(): self
    {
        return $this->state(fn (): array => [
            'type' => TransactionType::Expense->value,
            'category' => $this->faker->randomElement(TransactionCategory::forType(TransactionType::Expense))->value,
        ]);
    }

    public function on(NepaliDate $date): self
    {
        return $this->state(fn (): array => [
            'nepali_date' => $date->toStorageString(),
            'english_date' => $date->toAd()->format('Y-m-d'),
        ]);
    }
}
