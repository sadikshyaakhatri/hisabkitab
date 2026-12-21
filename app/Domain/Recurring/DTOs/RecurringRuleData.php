<?php

declare(strict_types=1);

namespace App\Domain\Recurring\DTOs;

use App\Domain\Transactions\Enums\PaymentMethod;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use Illuminate\Http\Request;

/**
 * Validated data needed to create or update a recurring rule.
 */
final readonly class RecurringRuleData
{
    public function __construct(
        public TransactionType $type,
        public float $amount,
        public TransactionCategory $category,
        public int $dayOfMonth,
        public ?string $description = null,
        public ?PaymentMethod $paymentMethod = null,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $description = $validated['description'] ?? null;
        $description = is_string($description) ? trim($description) : null;

        return new self(
            type: TransactionType::from((string) $validated['type']),
            amount: (float) $validated['amount'],
            category: TransactionCategory::from((string) $validated['category']),
            dayOfMonth: (int) $validated['day_of_month'],
            description: $description === '' ? null : $description,
            paymentMethod: PaymentMethod::tryFrom((string) ($validated['payment_method'] ?? '')),
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'type' => $this->type->value,
            'amount' => $this->amount,
            'category' => $this->category->value,
            'description' => $this->description,
            'payment_method' => $this->paymentMethod?->value,
            'day_of_month' => $this->dayOfMonth,
        ];
    }
}
