<?php

declare(strict_types=1);

namespace App\Domain\Recurring\Repositories;

use App\Domain\Recurring\DTOs\RecurringRuleData;
use App\Domain\Recurring\Models\RecurringRule;
use App\Domain\Transactions\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Collection;

interface RecurringRuleRepository
{
    /** @return Collection<int, RecurringRule> */
    public function allFor(User $user): Collection;

    /** @return Collection<int, RecurringRule> */
    public function activeFor(User $user): Collection;

    /**
     * Ids of the rules that already produced a transaction inside the given
     * English date range.
     *
     * @return array<int, int>
     */
    public function idsFulfilledBetween(User $user, string $startDate, string $endDate): array;

    /**
     * The transaction this rule already produced inside the date range, if
     * any. Used to keep a repeated confirmation from recording twice.
     */
    public function fulfilmentFor(RecurringRule $rule, string $startDate, string $endDate): ?Transaction;

    public function create(User $user, RecurringRuleData $data): RecurringRule;

    public function update(RecurringRule $rule, RecurringRuleData $data): RecurringRule;

    public function setActive(RecurringRule $rule, bool $isActive): RecurringRule;

    public function skipFor(RecurringRule $rule, int $year, int $month): RecurringRule;

    public function delete(RecurringRule $rule): void;
}
