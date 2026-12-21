<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\DTOs;

use App\Domain\Transactions\Enums\TransactionCategory;

/**
 * One category's share of the month's spending.
 */
final readonly class CategorySlice
{
    public function __construct(
        public TransactionCategory $category,
        public float $amount,
        public float $percentage,
    ) {
    }
}
