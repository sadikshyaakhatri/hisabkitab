<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Repositories;

use App\Domain\Transactions\DTOs\QuickAddSuggestion;
use App\Domain\Transactions\DTOs\TransactionData;
use App\Domain\Transactions\DTOs\TransactionFilters;
use App\Domain\Transactions\Enums\TransactionType;
use App\Domain\Transactions\Models\Transaction;
use App\Models\User;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class EloquentTransactionRepository implements TransactionRepository
{
    /** One-off spends aren't habits, so don't offer them as shortcuts. */
    private const MIN_USES_TO_SUGGEST = 2;


    public function paginateFor(User $user, TransactionFilters $filters, int $perPage): LengthAwarePaginator
    {
        return $this->applyFilters($this->scopedQuery($user), $filters)
            ->latestFirst()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function recentFor(User $user, int $limit): Collection
    {
        return $this->scopedQuery($user)->latestFirst()->limit($limit)->get();
    }

    public function betweenDates(User $user, string $startDate, string $endDate): Collection
    {
        return $this->inDateRange($this->scopedQuery($user), $startDate, $endDate)
            ->latestFirst()
            ->get();
    }

    public function allFor(User $user): Collection
    {
        return $this->scopedQuery($user)
            ->orderBy('english_date')
            ->orderBy('id')
            ->get();
    }

    public function totalFor(User $user, string $type): float
    {
        return (float) $this->scopedQuery($user)->where('type', $type)->sum('amount');
    }

    public function spendingByCategory(User $user, string $startDate, string $endDate): array
    {
        return $this->inDateRange(
            $this->scopedQuery($user)->where('type', TransactionType::Expense->value),
            $startDate,
            $endDate,
        )
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(static fn (mixed $total): float => (float) $total)
            ->all();
    }

    public function frequentExpenses(User $user, string $since, int $limit): array
    {
        return $this->scopedQuery($user)
            ->where('type', TransactionType::Expense->value)
            ->where('english_date', '>=', $since)
            ->selectRaw('category, amount, COUNT(*) as uses, MAX(description) as description')
            ->groupBy('category', 'amount')
            // SQL Server can't see a select alias from HAVING, so repeat it.
            ->havingRaw('COUNT(*) >= ?', [self::MIN_USES_TO_SUGGEST])
            ->orderByDesc('uses')
            ->orderByDesc('amount')
            ->limit($limit)
            ->get()
            ->map(static fn (Transaction $row): QuickAddSuggestion => new QuickAddSuggestion(
                category: $row->category,
                amount: (float) $row->amount,
                description: $row->description,
            ))
            ->all();
    }

    public function spendingByPaymentMethod(User $user, string $startDate, string $endDate): array
    {
        return $this->inDateRange(
            $this->scopedQuery($user)->where('type', TransactionType::Expense->value),
            $startDate,
            $endDate,
        )
            ->selectRaw('payment_method, SUM(amount) as total')
            ->groupBy('payment_method')
            ->get()
            // An unset method groups under a key of its own rather than
            // vanishing, so the breakdown still adds up to the total.
            ->mapWithKeys(static fn (Transaction $row): array => [
                $row->getRawOriginal('payment_method') ?? 'unset' => (float) $row->total,
            ])
            ->all();
    }

    public function totalsByTypeBetween(User $user, string $startDate, string $endDate): array
    {
        return $this->inDateRange($this->scopedQuery($user), $startDate, $endDate)
            ->selectRaw('type, SUM(amount) as total')
            ->groupBy('type')
            ->pluck('total', 'type')
            ->map(static fn (mixed $total): float => (float) $total)
            ->all();
    }

    public function loggedDatesSince(User $user, string $since): array
    {
        return $this->scopedQuery($user)
            ->where('english_date', '>=', $since)
            ->pluck('english_date')
            ->map(static fn (mixed $date): string => $date instanceof DateTimeInterface
                ? $date->format('Y-m-d')
                : substr((string) $date, 0, 10))
            ->unique()
            ->values()
            ->all();
    }

    public function create(User $user, TransactionData $data): Transaction
    {
        return $user->transactions()->create([
            ...$data->toAttributes(),
            'household_id' => $user->household_id,
        ]);
    }

    public function update(Transaction $transaction, TransactionData $data): Transaction
    {
        $transaction->update($data->toAttributes());

        return $transaction->refresh();
    }

    public function delete(Transaction $transaction): void
    {
        $transaction->delete();
    }

    /** @return Builder<Transaction> */
    private function scopedQuery(User $user): Builder
    {
        return Transaction::query()->visibleTo($user);
    }

    /**
     * Filters to a day range, both ends inclusive.
     *
     * The upper bound is half-open on the following day rather than `<=` the
     * last day: `english_date` can carry a 00:00:00 time component depending
     * on the driver, and comparing that against a bare "Y-m-d" string would
     * drop the final day. Staying a plain comparison also keeps the
     * (user_id, english_date) / (household_id, english_date) indexes usable.
     *
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    private function inDateRange(Builder $query, string $startDate, string $endDate): Builder
    {
        $dayAfterEnd = (new DateTimeImmutable($endDate))->modify('+1 day')->format('Y-m-d');

        return $query
            ->where('english_date', '>=', $startDate)
            ->where('english_date', '<', $dayAfterEnd);
    }

    /**
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    private function applyFilters(Builder $query, TransactionFilters $filters): Builder
    {
        return $query
            ->when(
                $filters->type !== null,
                static fn (Builder $query): Builder => $query->where('type', $filters->type->value),
            )
            ->when(
                $filters->category !== null,
                static fn (Builder $query): Builder => $query->where('category', $filters->category->value),
            )
            ->when(
                $filters->englishDateRange() !== null,
                fn (Builder $query): Builder => $this->inDateRange(
                    $query,
                    ...$filters->englishDateRange(),
                ),
            )
            ->when(
                $filters->search !== null,
                static fn (Builder $query): Builder => $query->where('description', 'like', '%' . $filters->search . '%'),
            )
            ->when(
                $filters->paymentMethod !== null,
                static fn (Builder $query): Builder => $query->where('payment_method', $filters->paymentMethod->value),
            );
    }
}
