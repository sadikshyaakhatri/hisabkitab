<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Recurring\Models\RecurringRule;
use App\Models\User;

final class RecurringRulePolicy
{
    public function view(User $user, RecurringRule $rule): bool
    {
        return $this->owns($user, $rule);
    }

    public function update(User $user, RecurringRule $rule): bool
    {
        return $this->owns($user, $rule);
    }

    public function delete(User $user, RecurringRule $rule): bool
    {
        return $this->owns($user, $rule);
    }

    private function owns(User $user, RecurringRule $rule): bool
    {
        return $user->id === $rule->user_id;
    }
}
