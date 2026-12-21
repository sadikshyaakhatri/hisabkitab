<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Services;

use App\Domain\Transactions\DTOs\TransactionData;
use App\Domain\Transactions\DTOs\TransactionFilters;
use App\Domain\Transactions\Models\Transaction;
use App\Domain\Transactions\Repositories\TransactionRepository;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final readonly class TransactionService
{
    private const PER_PAGE = 15;

    public function __construct(private TransactionRepository $transactions)
    {
    }

    /** @return LengthAwarePaginator<int, Transaction> */
    public function list(User $user, TransactionFilters $filters): LengthAwarePaginator
    {
        return $this->transactions->paginateFor($user, $filters, self::PER_PAGE);
    }

    /** @return Collection<int, Transaction> */
    public function recent(User $user, int $limit = 6): Collection
    {
        return $this->transactions->recentFor($user, $limit);
    }

    /** @return Collection<int, Transaction> Every transaction visible to the user, for export. */
    public function allFor(User $user): Collection
    {
        return $this->transactions->allFor($user);
    }

    public function record(User $user, TransactionData $data): Transaction
    {
        return $this->transactions->create($user, $data);
    }

    public function update(Transaction $transaction, TransactionData $data): Transaction
    {
        return $this->transactions->update($transaction, $data);
    }

    public function delete(Transaction $transaction): void
    {
        $this->transactions->delete($transaction);
    }
}
