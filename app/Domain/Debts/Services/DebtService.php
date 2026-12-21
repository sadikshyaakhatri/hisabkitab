<?php

declare(strict_types=1);

namespace App\Domain\Debts\Services;

use App\Domain\Debts\DTOs\DebtData;
use App\Domain\Debts\DTOs\DebtSummary;
use App\Domain\Debts\Enums\DebtDirection;
use App\Domain\Debts\Models\Debt;
use App\Domain\Debts\Repositories\DebtRepository;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Support\Collection;

/**
 * सापटी — money lent to and borrowed from people.
 *
 * Everything here is kept out of the transaction ledger. Handing a friend
 * Rs 2,000 is not spending and getting it back is not earning, so the
 * dashboard shows these as their own standing figure rather than rolling
 * them into income, expenses or the budget.
 */
final readonly class DebtService
{
    public function __construct(private DebtRepository $debts)
    {
    }

    /** @return Collection<int, Debt> */
    public function listFor(User $user): Collection
    {
        return $this->debts->allFor($user);
    }

    /** Open debts only, newest first — the ones still worth chasing. */
    public function openFor(User $user): Collection
    {
        return $this->listFor($user)->reject(
            static fn (Debt $debt): bool => $debt->isSettled(),
        )->values();
    }

    public function settledFor(User $user): Collection
    {
        return $this->listFor($user)->filter(
            static fn (Debt $debt): bool => $debt->isSettled(),
        )->values();
    }

    public function summaryFor(User $user): DebtSummary
    {
        $open = $this->openFor($user);

        return new DebtSummary(
            owedToYou: $this->outstandingIn($open, DebtDirection::Lent),
            owedByYou: $this->outstandingIn($open, DebtDirection::Borrowed),
            openCount: $open->count(),
        );
    }

    public function record(User $user, DebtData $data): Debt
    {
        return $this->debts->create($user, $data);
    }

    public function addRepayment(Debt $debt, float $amount, ?NepaliDate $date = null): Debt
    {
        // Never accept more than is left, so a debt cannot go negative.
        $amount = min($amount, $debt->outstanding());

        return $this->debts->addRepayment($debt, $amount, $date ?? NepaliDate::today());
    }

    /** Clears whatever is left in one go. */
    public function settleInFull(Debt $debt, ?NepaliDate $date = null): Debt
    {
        return $this->addRepayment($debt, $debt->outstanding(), $date);
    }

    public function delete(Debt $debt): void
    {
        $this->debts->delete($debt);
    }

    /** @param Collection<int, Debt> $debts */
    private function outstandingIn(Collection $debts, DebtDirection $direction): float
    {
        return $debts
            ->filter(static fn (Debt $debt): bool => $debt->direction === $direction)
            ->sum(static fn (Debt $debt): float => $debt->outstanding());
    }
}
