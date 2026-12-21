<?php

declare(strict_types=1);

namespace App\Http\Requests\Transactions;

use App\Domain\Transactions\Enums\TransactionType;
use App\Domain\Transactions\Models\Transaction;

/**
 * Editing keeps a transaction's original type, so the allowed categories
 * follow the transaction being edited rather than the payload.
 */
final class UpdateTransactionRequest extends TransactionRequest
{
    /**
     * Runs before validation, so someone else's transaction is refused
     * outright rather than being told which categories it accepts.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('transaction'));
    }

    protected function transactionType(): TransactionType
    {
        /** @var Transaction $transaction */
        $transaction = $this->route('transaction');

        return $transaction->type;
    }
}
