<?php

declare(strict_types=1);

namespace App\Domain\Reports\DTOs;

use App\Support\NepaliDate\NepaliDate;

/**
 * One Nepali month's income and spending inside a fiscal year.
 */
final readonly class MonthTotals
{
    public function __construct(
        public NepaliDate $month,
        public float $income,
        public float $expenses,
    ) {
    }

    public function balance(): float
    {
        return $this->income - $this->expenses;
    }

    public function isEmpty(): bool
    {
        return $this->income <= 0.0 && $this->expenses <= 0.0;
    }

    /** Height of this month's bar as a share of the busiest month. */
    public function barHeight(float $peak): float
    {
        if ($peak <= 0.0) {
            return 0.0;
        }

        return round($this->expenses / $peak * 100, 1);
    }
}
