<?php

declare(strict_types=1);

namespace App\Http\Requests\Transactions;

use App\Domain\Transactions\Enums\TransactionType;

final class StoreIncomeRequest extends TransactionRequest
{
    protected function transactionType(): TransactionType
    {
        return TransactionType::Income;
    }
}
