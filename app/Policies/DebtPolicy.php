<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Debts\Models\Debt;
use App\Models\User;

final class DebtPolicy
{
    public function update(User $user, Debt $debt): bool
    {
        return $this->owns($user, $debt);
    }

    public function delete(User $user, Debt $debt): bool
    {
        return $this->owns($user, $debt);
    }

    private function owns(User $user, Debt $debt): bool
    {
        return $user->id === $debt->user_id;
    }
}
