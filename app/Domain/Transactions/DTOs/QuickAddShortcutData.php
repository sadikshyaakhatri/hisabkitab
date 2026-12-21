<?php

declare(strict_types=1);

namespace App\Domain\Transactions\DTOs;

use App\Domain\Transactions\Enums\TransactionCategory;
use Illuminate\Http\Request;

/**
 * Validated data for pinning, renaming or hiding a quick-add shortcut.
 */
final readonly class QuickAddShortcutData
{
    public function __construct(
        public TransactionCategory $category,
        public float $amount,
        public ?string $label = null,
        public bool $isHidden = false,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $label = $validated['label'] ?? null;
        $label = is_string($label) ? trim($label) : null;

        return new self(
            category: TransactionCategory::from((string) $validated['category']),
            amount: (float) $validated['amount'],
            label: $label === '' ? null : $label,
            isHidden: (bool) ($validated['is_hidden'] ?? false),
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'category' => $this->category->value,
            'amount' => $this->amount,
            'label' => $this->label,
            'is_hidden' => $this->isHidden,
        ];
    }
}
