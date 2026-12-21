<?php

declare(strict_types=1);

namespace App\Domain\Transactions\DTOs;

use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Models\QuickAddShortcut;

/**
 * A category and amount offered as a one-tap button.
 *
 * Either pinned by the user or learned from what they record often; the chip
 * looks the same either way, but only a pinned one can be renamed.
 */
final readonly class QuickAddSuggestion
{
    public function __construct(
        public TransactionCategory $category,
        public float $amount,
        public ?string $description = null,
        public ?int $shortcutId = null,
    ) {
    }

    public static function fromShortcut(QuickAddShortcut $shortcut): self
    {
        return new self(
            category: $shortcut->category,
            amount: (float) $shortcut->amount,
            description: $shortcut->label,
            shortcutId: $shortcut->id,
        );
    }

    public function isPinned(): bool
    {
        return $this->shortcutId !== null;
    }

    /** Short label for the chip, e.g. "Chiya" or the category name. */
    public function label(): string
    {
        return $this->description ?? $this->category->label();
    }

    /** Identifies the category/amount pair a shortcut row refers to. */
    public function key(): string
    {
        return $this->category->value . ':' . $this->amount;
    }
}
