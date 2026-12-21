<?php

declare(strict_types=1);

namespace App\Domain\Budgets\DTOs;

use App\Domain\Transactions\Enums\TransactionCategory;

/**
 * How much of a budget has been spent, ready for the progress bar.
 */
final readonly class BudgetProgress
{
    public function __construct(
        public float $limit,
        public float $spent,
        public ?TransactionCategory $category = null,
    ) {
    }

    public function remaining(): float
    {
        return $this->limit - $this->spent;
    }

    public function isOverspent(): bool
    {
        return $this->spent > $this->limit;
    }

    /** Capped at 100 so the bar never overflows its track. */
    public function percentage(): float
    {
        if ($this->limit <= 0.0) {
            return 0.0;
        }

        return min(100.0, round($this->spent / $this->limit * 100, 1));
    }

    /** Uncapped, so "120%" can still be shown in the label. */
    public function rawPercentage(): float
    {
        if ($this->limit <= 0.0) {
            return 0.0;
        }

        return round($this->spent / $this->limit * 100, 1);
    }

    public function label(): string
    {
        return $this->category?->label() ?? 'Monthly budget';
    }

    /** Fill colour that escalates as the budget runs down. */
    public function barColour(): string
    {
        return match (true) {
            $this->isOverspent() => '#F4A6A6',
            $this->rawPercentage() >= 80 => '#FFD6A5',
            default => '#A8D8B9',
        };
    }
}
