<?php

declare(strict_types=1);

namespace App\Domain\Debts\DTOs;

/**
 * What is still outstanding in each direction.
 *
 * These totals sit apart from income and expenses on purpose: a loan moves
 * money without being either, so folding it into the balance would misstate
 * both sides.
 */
final readonly class DebtSummary
{
    public function __construct(
        public float $owedToYou,
        public float $owedByYou,
        public int $openCount,
    ) {
    }

    /** Net position: positive means more is owed to you than by you. */
    public function net(): float
    {
        return $this->owedToYou - $this->owedByYou;
    }

    public function hasAny(): bool
    {
        return $this->openCount > 0;
    }
}
