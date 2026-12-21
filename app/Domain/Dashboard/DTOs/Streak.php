<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\DTOs;

/**
 * How many days in a row the user has recorded something.
 *
 * A streak stays alive if yesterday was logged but today has not been yet —
 * otherwise it would appear broken every morning before the first entry.
 *
 * One missed day is forgiven: if exactly one day was skipped, the run is
 * "at risk" rather than over, and logging again today restores it in full.
 * Two missed days in a row is a genuine break — the count starts over.
 */
final readonly class Streak
{
    public function __construct(
        public int $days,
        public bool $loggedToday,
        public bool $atRisk = false,
    ) {
    }

    public function isActive(): bool
    {
        return $this->days > 0;
    }

    /** Only worth showing once it is genuinely a run, not a single day. */
    public function isWorthShowing(): bool
    {
        return $this->days >= 2;
    }
}
