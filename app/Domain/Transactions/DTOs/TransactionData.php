<?php

declare(strict_types=1);

namespace App\Domain\Transactions\DTOs;

use App\Domain\Transactions\Enums\PaymentMethod;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Http\Request;

/**
 * Validated data needed to create or update a transaction.
 */
final readonly class TransactionData
{
    public function __construct(
        public TransactionType $type,
        public float $amount,
        public TransactionCategory $category,
        public NepaliDate $nepaliDate,
        public ?string $description = null,
        public ?PaymentMethod $paymentMethod = null,
        public ?string $remittanceSender = null,
        public ?string $remittanceSourceCurrency = null,
    ) {
    }

    public static function fromRequest(Request $request, TransactionType $type): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $category = TransactionCategory::from((string) $validated['category']);
        $isRemittance = $category === TransactionCategory::Remittance;

        return new self(
            type: $type,
            amount: (float) $validated['amount'],
            category: $category,
            nepaliDate: NepaliDate::parse((string) $validated['nepali_date']),
            description: self::trimmedOrNull($validated['description'] ?? null),
            paymentMethod: PaymentMethod::tryFrom((string) ($validated['payment_method'] ?? '')),
            // Only meaningful on the remittance category — dropped for any
            // other category even if a stale value rode along in the payload.
            remittanceSender: $isRemittance ? self::trimmedOrNull($validated['remittance_sender'] ?? null) : null,
            remittanceSourceCurrency: $isRemittance
                ? self::upperOrNull($validated['remittance_source_currency'] ?? null)
                : null,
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
            'remittance_sender' => $this->remittanceSender,
            'remittance_source_currency' => $this->remittanceSourceCurrency,
            'nepali_date' => $this->nepaliDate->toStorageString(),
            'english_date' => $this->nepaliDate->toAd()->format('Y-m-d'),
        ];
    }

    private static function trimmedOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function upperOrNull(mixed $value): ?string
    {
        $trimmed = self::trimmedOrNull($value);

        return $trimmed === null ? null : mb_strtoupper($trimmed);
    }
}
