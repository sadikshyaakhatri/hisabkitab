<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Repositories;

use App\Domain\Transactions\DTOs\QuickAddSuggestion;
use App\Domain\Transactions\DTOs\TransactionData;
use App\Domain\Transactions\DTOs\TransactionFilters;
use App\Domain\Transactions\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TransactionRepository
{
    /** @return LengthAwarePaginator<int, Transaction> */
    public function paginateFor(User $user, TransactionFilters $filters, int $perPage): LengthAwarePaginator;

    /** @return Collection<int, Transaction> */
    public function recentFor(User $user, int $limit): Collection;

    /** @return Collection<int, Transaction> */
    public function betweenDates(User $user, string $startDate, string $endDate): Collection;

    /** Every transaction visible to the user, oldest first — for a full export. */
    public function allFor(User $user): Collection;

    public function totalFor(User $user, string $type): float;

    /** @return array<string, float> Category value => total spent. */
    public function spendingByCategory(User $user, string $startDate, string $endDate): array;

    /**
     * The expense category/amount pairs the user records most often since a
     * given date, most frequent first.
     *
     * @return array<int, QuickAddSuggestion>
     */
    public function frequentExpenses(User $user, string $since, int $limit): array;

    /**
     * Expense totals per payment method in a range. Rows with no method set
     * are grouped under the key "unset".
     *
     * @return array<string, float>
     */
    public function spendingByPaymentMethod(User $user, string $startDate, string $endDate): array;

    /**
     * Income and expense totals in a range, keyed by type value.
     *
     * @return array<string, float>
     */
    public function totalsByTypeBetween(User $user, string $startDate, string $endDate): array;

    /**
     * Distinct English dates ("Y-m-d") the user recorded anything on, from
     * the given date onwards. Used to work out the logging streak.
     *
     * @return array<int, string>
     */
    public function loggedDatesSince(User $user, string $since): array;

    public function create(User $user, TransactionData $data): Transaction;

    public function update(Transaction $transaction, TransactionData $data): Transaction;

    public function delete(Transaction $transaction): void;
}
