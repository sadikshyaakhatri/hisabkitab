<?php

declare(strict_types=1);

namespace App\Domain\Recurring\Repositories;

use App\Domain\Recurring\DTOs\RecurringRuleData;
use App\Domain\Recurring\Models\RecurringRule;
use App\Domain\Transactions\Models\Transaction;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Support\Collection;

final class EloquentRecurringRuleRepository implements RecurringRuleRepository
{
    public function allFor(User $user): Collection
    {
        return $user->recurringRules()
            ->orderBy('day_of_month')
            ->get();
    }

    public function activeFor(User $user): Collection
    {
        return $user->recurringRules()
            ->active()
            ->orderBy('day_of_month')
            ->get();
    }

    public function idsFulfilledBetween(User $user, string $startDate, string $endDate): array
    {
        $dayAfterEnd = (new DateTimeImmutable($endDate))->modify('+1 day')->format('Y-m-d');

        return $user->transactions()
            ->whereNotNull('recurring_rule_id')
            ->where('english_date', '>=', $startDate)
            ->where('english_date', '<', $dayAfterEnd)
            ->pluck('recurring_rule_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function fulfilmentFor(RecurringRule $rule, string $startDate, string $endDate): ?Transaction
    {
        $dayAfterEnd = (new DateTimeImmutable($endDate))->modify('+1 day')->format('Y-m-d');

        return $rule->transactions()
            ->where('english_date', '>=', $startDate)
            ->where('english_date', '<', $dayAfterEnd)
            ->first();
    }

    public function create(User $user, RecurringRuleData $data): RecurringRule
    {
        return $user->recurringRules()->create($data->toAttributes());
    }

    public function update(RecurringRule $rule, RecurringRuleData $data): RecurringRule
    {
        $rule->update($data->toAttributes());

        return $rule->refresh();
    }

    public function setActive(RecurringRule $rule, bool $isActive): RecurringRule
    {
        $rule->update(['is_active' => $isActive]);

        return $rule->refresh();
    }

    public function skipFor(RecurringRule $rule, int $year, int $month): RecurringRule
    {
        $rule->update([
            'skipped_year' => $year,
            'skipped_month' => $month,
        ]);

        return $rule->refresh();
    }

    public function delete(RecurringRule $rule): void
    {
        $rule->delete();
    }
}
