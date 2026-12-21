<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Repositories;

use App\Domain\Transactions\DTOs\QuickAddShortcutData;
use App\Domain\Transactions\Models\QuickAddShortcut;
use App\Models\User;
use Illuminate\Support\Collection;

interface QuickAddShortcutRepository
{
    /** @return Collection<int, QuickAddShortcut> */
    public function pinnedFor(User $user): Collection;

    /** @return Collection<int, QuickAddShortcut> */
    public function hiddenFor(User $user): Collection;

    /** Creates the shortcut, or updates it if that category/amount already has one. */
    public function save(User $user, QuickAddShortcutData $data): QuickAddShortcut;

    public function update(QuickAddShortcut $shortcut, QuickAddShortcutData $data): QuickAddShortcut;

    /** Moves a pinned shortcut one place up or down the row. */
    public function move(QuickAddShortcut $shortcut, int $direction): void;

    public function delete(QuickAddShortcut $shortcut): void;
}
