<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Transactions\Models\QuickAddShortcut;
use App\Models\User;

final class QuickAddShortcutPolicy
{
    public function update(User $user, QuickAddShortcut $shortcut): bool
    {
        return $this->owns($user, $shortcut);
    }

    public function delete(User $user, QuickAddShortcut $shortcut): bool
    {
        return $this->owns($user, $shortcut);
    }

    private function owns(User $user, QuickAddShortcut $shortcut): bool
    {
        return $user->id === $shortcut->user_id;
    }
}
