<?php

declare(strict_types=1);

namespace App\Domain\Recurring\DTOs;

use App\Domain\Recurring\Models\RecurringRule;
use App\Support\NepaliDate\NepaliDate;

/**
 * A recurring rule that has come round this Nepali month and is waiting for
 * the user to confirm it.
 */
final readonly class DueRule
{
    public function __construct(
        public RecurringRule $rule,
        public NepaliDate $date,
        public int $daysOverdue,
    ) {
    }

    public function isOverdue(): bool
    {
        return $this->daysOverdue > 0;
    }
}
