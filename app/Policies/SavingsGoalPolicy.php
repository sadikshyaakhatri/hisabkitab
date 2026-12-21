<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Goals\Models\SavingsGoal;
use App\Models\User;

final class SavingsGoalPolicy
{
    public function update(User $user, SavingsGoal $goal): bool
    {
        return $this->owns($user, $goal);
    }

    public function delete(User $user, SavingsGoal $goal): bool
    {
        return $this->owns($user, $goal);
    }

    private function owns(User $user, SavingsGoal $goal): bool
    {
        return $user->id === $goal->user_id;
    }
}
