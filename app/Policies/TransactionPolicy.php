<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Transactions\Models\Transaction;
use App\Models\User;

final class TransactionPolicy
{
    public function view(User $user, Transaction $transaction): bool
    {
        return $this->owns($user, $transaction);
    }

    public function update(User $user, Transaction $transaction): bool
    {
        return $this->owns($user, $transaction);
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        return $this->owns($user, $transaction);
    }

    /**
     * The recorder always keeps access; a household member also gets it
     * for anything recorded into the household they're currently in.
     */
    private function owns(User $user, Transaction $transaction): bool
    {
        if ($user->id === $transaction->user_id) {
            return true;
        }

        return $transaction->household_id !== null
            && $transaction->household_id === $user->household_id;
    }
}
