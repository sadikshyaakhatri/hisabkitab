<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Repositories;

use App\Domain\Transactions\DTOs\QuickAddShortcutData;
use App\Domain\Transactions\Models\QuickAddShortcut;
use App\Models\User;
use Illuminate\Support\Collection;

final class EloquentQuickAddShortcutRepository implements QuickAddShortcutRepository
{
    public function pinnedFor(User $user): Collection
    {
        return $user->quickAddShortcuts()->pinned()->get();
    }

    public function hiddenFor(User $user): Collection
    {
        return $user->quickAddShortcuts()->hidden()->get();
    }

    public function save(User $user, QuickAddShortcutData $data): QuickAddShortcut
    {
        $attributes = $data->toAttributes();

        // Pinning something previously hidden (or the reverse) flips the same
        // row rather than colliding with the category/amount unique index.
        $existing = $user->quickAddShortcuts()
            ->where('category', $data->category->value)
            ->where('amount', $data->amount)
            ->first();

        if ($existing !== null) {
            $existing->update($attributes);

            return $existing->refresh();
        }

        return $user->quickAddShortcuts()->create($attributes + [
            'position' => $this->nextPosition($user),
        ]);
    }

    public function update(QuickAddShortcut $shortcut, QuickAddShortcutData $data): QuickAddShortcut
    {
        $shortcut->update($data->toAttributes());

        return $shortcut->refresh();
    }

    public function move(QuickAddShortcut $shortcut, int $direction): void
    {
        $ordered = $shortcut->user->quickAddShortcuts()->pinned()->get();

        $index = $ordered->search(static fn (QuickAddShortcut $s): bool => $s->id === $shortcut->id);

        if ($index === false) {
            return;
        }

        $target = $index + $direction;

        if ($target < 0 || $target >= $ordered->count()) {
            return;
        }

        // Rewrite positions from the reordered list so they stay contiguous.
        $reordered = $ordered->values()->all();
        [$reordered[$index], $reordered[$target]] = [$reordered[$target], $reordered[$index]];

        foreach ($reordered as $position => $row) {
            $row->update(['position' => $position]);
        }
    }

    public function delete(QuickAddShortcut $shortcut): void
    {
        $shortcut->delete();
    }

    private function nextPosition(User $user): int
    {
        return (int) $user->quickAddShortcuts()->max('position') + 1;
    }
}
