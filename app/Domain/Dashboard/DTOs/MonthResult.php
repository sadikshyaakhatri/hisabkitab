<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\DTOs;

use App\Support\NepaliDate\NepaliDate;

/**
 * How last Nepali month finished against its budget — shown only when the
 * month came in under, so it reads as a genuine win rather than a scolding.
 */
final readonly class MonthResult
{
    public function __construct(
        public NepaliDate $month,
        public float $limit,
        public float $spent,
    ) {
    }

    public function saved(): float
    {
        return $this->limit - $this->spent;
    }

    public function wasUnderBudget(): bool
    {
        return $this->saved() > 0;
    }
}
