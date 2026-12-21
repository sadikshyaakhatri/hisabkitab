<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\DTOs;

/**
 * How much is left to spend today if the rest of the month is to stay
 * inside the monthly budget.
 *
 * The figure is deliberately naive — budget left divided by days left,
 * counting today. People can reason about that; a forecast they cannot
 * reproduce in their head is not trusted at a shop counter.
 */
final readonly class SafeToSpend
{
    public function __construct(
        public float $budgetRemaining,
        public int $daysRemaining,
    ) {
    }

    /** Spend allowance for today, floored at zero. */
    public function perDay(): float
    {
        if ($this->daysRemaining < 1) {
            return 0.0;
        }

        return max(0.0, $this->budgetRemaining / $this->daysRemaining);
    }

    public function isOverspent(): bool
    {
        return $this->budgetRemaining < 0.0;
    }

    /** True when the daily allowance has dropped far enough to be worth flagging. */
    public function isTight(): bool
    {
        return ! $this->isOverspent() && $this->perDay() < 200.0;
    }
}
