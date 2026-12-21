<?php

declare(strict_types=1);

namespace App\Domain\Recurring\Services;

use App\Domain\Recurring\DTOs\DueRule;
use App\Domain\Recurring\DTOs\RecurringRuleData;
use App\Domain\Recurring\Models\RecurringRule;
use App\Domain\Recurring\Repositories\RecurringRuleRepository;
use App\Domain\Transactions\Enums\TransactionType;
use App\Domain\Transactions\Models\Transaction;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Support\Collection;

/**
 * Monthly bills the user already knows about.
 *
 * Rules never write to the ledger by themselves. Once a rule's day arrives it
 * is offered on the dashboard, and only a confirmation records it — so the
 * ledger keeps saying what actually happened rather than what was predicted.
 */
final readonly class RecurringService
{
    public function __construct(private RecurringRuleRepository $rules)
    {
    }

    /** @return Collection<int, RecurringRule> */
    public function listFor(User $user): Collection
    {
        return $this->rules->allFor($user);
    }

    /**
     * Rules whose day has arrived this Nepali month and which have neither
     * been confirmed nor skipped yet.
     *
     * @return array<int, DueRule>
     */
    public function dueFor(User $user, ?NepaliDate $today = null): array
    {
        $today ??= NepaliDate::today();
        $monthStart = $today->startOfMonth();

        $fulfilled = $this->rules->idsFulfilledBetween(
            $user,
            $monthStart->toAd()->format('Y-m-d'),
            $monthStart->endOfMonth()->toAd()->format('Y-m-d'),
        );

        $due = [];

        foreach ($this->rules->activeFor($user) as $rule) {
            if (in_array($rule->id, $fulfilled, true)) {
                continue;
            }

            if ($rule->isSkippedFor($today->year, $today->month)) {
                continue;
            }

            $date = $rule->dateIn($today->year, $today->month);

            // Not its day yet — offer it when it comes round.
            if ($date->day > $today->day) {
                continue;
            }

            $due[] = new DueRule(
                rule: $rule,
                date: $date,
                daysOverdue: $today->day - $date->day,
            );
        }

        return $due;
    }

    /**
     * Records the rule as a real transaction, dated the day it fell due.
     *
     * A rule can only land once per Nepali month: a double-click or a
     * resubmitted form returns the transaction already recorded rather than
     * charging the ledger twice.
     */
    public function confirm(User $user, RecurringRule $rule, ?NepaliDate $today = null): Transaction
    {
        $today ??= NepaliDate::today();
        $monthStart = $today->startOfMonth();

        $existing = $this->rules->fulfilmentFor(
            $rule,
            $monthStart->toAd()->format('Y-m-d'),
            $monthStart->endOfMonth()->toAd()->format('Y-m-d'),
        );

        if ($existing !== null) {
            return $existing;
        }

        $date = $rule->dateIn($today->year, $today->month);

        return $user->transactions()->create([
            'recurring_rule_id' => $rule->id,
            'household_id' => $user->household_id,
            'type' => $rule->type->value,
            'amount' => (float) $rule->amount,
            'category' => $rule->category->value,
            'description' => $rule->description,
            'payment_method' => $rule->payment_method?->value,
            'nepali_date' => $date->toStorageString(),
            'english_date' => $date->toAd()->format('Y-m-d'),
        ]);
    }

    public function skipThisMonth(RecurringRule $rule, ?NepaliDate $today = null): RecurringRule
    {
        $today ??= NepaliDate::today();

        return $this->rules->skipFor($rule, $today->year, $today->month);
    }

    public function create(User $user, RecurringRuleData $data): RecurringRule
    {
        return $this->rules->create($user, $data);
    }

    public function update(RecurringRule $rule, RecurringRuleData $data): RecurringRule
    {
        return $this->rules->update($rule, $data);
    }

    public function toggle(RecurringRule $rule): RecurringRule
    {
        return $this->rules->setActive($rule, ! $rule->is_active);
    }

    public function delete(RecurringRule $rule): void
    {
        $this->rules->delete($rule);
    }

    /** Total of the active rules of one type, for the "expected each month" line. */
    public function monthlyTotal(User $user, TransactionType $type): float
    {
        return $this->rules->activeFor($user)
            ->filter(static fn (RecurringRule $rule): bool => $rule->type === $type)
            ->sum(static fn (RecurringRule $rule): float => (float) $rule->amount);
    }
}
