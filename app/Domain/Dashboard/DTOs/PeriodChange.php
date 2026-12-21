<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\DTOs;

/**
 * How a figure moved against the same measure last Nepali month.
 *
 * Null rather than zero when there is nothing to compare against yet —
 * a brand-new account has no "last month" to be up or down against.
 */
final readonly class PeriodChange
{
    public function __construct(public float $percentage)
    {
    }

    public function isIncrease(): bool
    {
        return $this->percentage > 0.0;
    }

    public function isDecrease(): bool
    {
        return $this->percentage < 0.0;
    }

    public function rounded(): int
    {
        return (int) round(abs($this->percentage));
    }
}
