<?php

declare(strict_types=1);

namespace App\Domain\Goals\DTOs;

use App\Domain\Goals\Models\SavingsGoal;
use App\Support\NepaliDate\NepaliDate;

/**
 * A goal turned into the only two numbers that help: how far along it is, and
 * what to put aside this month to still get there.
 *
 * This is the sinking-fund idea — a big yearly cost like Dashain divided into
 * monthly pieces, so it stops arriving as a shock.
 */
final readonly class GoalProgress
{
    public function __construct(
        public SavingsGoal $goal,
        public int $monthsLeft,
        public int $daysLeft,
    ) {
    }

    public static function for(SavingsGoal $goal, NepaliDate $today): self
    {
        return new self(
            goal: $goal,
            monthsLeft: $today->monthsUntil($goal->target_nepali_date),
            daysLeft: $today->daysUntil($goal->target_nepali_date),
        );
    }

    /** What to set aside each remaining month to reach the target. */
    public function perMonth(): float
    {
        if ($this->goal->isReached() || $this->monthsLeft < 1) {
            return 0.0;
        }

        return $this->goal->remaining() / $this->monthsLeft;
    }

    public function hasPassed(): bool
    {
        return $this->daysLeft < 0;
    }

    /** Past its date without being met — worth flagging rather than hiding. */
    public function isMissed(): bool
    {
        return $this->hasPassed() && ! $this->goal->isReached();
    }

    public function barColour(): string
    {
        return match (true) {
            $this->goal->isReached() => '#A8D8B9',
            $this->isMissed() => '#F4A6A6',
            default => '#FBE49A',
        };
    }

    public function countdown(): string
    {
        return match (true) {
            $this->goal->isReached() => 'Target reached',
            $this->daysLeft === 0 => 'Today',
            $this->daysLeft === 1 => 'Tomorrow',
            $this->daysLeft > 0 => $this->daysLeft . ' days to go',
            default => abs($this->daysLeft) . ' days ago',
        };
    }
}
