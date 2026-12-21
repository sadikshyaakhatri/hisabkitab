<?php

declare(strict_types=1);

namespace App\Domain\Debts\DTOs;

use App\Domain\Debts\Enums\DebtDirection;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Http\Request;

/**
 * Validated data needed to record a debt.
 */
final readonly class DebtData
{
    public function __construct(
        public string $person,
        public DebtDirection $direction,
        public float $amount,
        public NepaliDate $nepaliDate,
        public ?string $description = null,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $description = $validated['description'] ?? null;
        $description = is_string($description) ? trim($description) : null;

        return new self(
            person: trim((string) $validated['person']),
            direction: DebtDirection::from((string) $validated['direction']),
            amount: (float) $validated['amount'],
            nepaliDate: NepaliDate::parse((string) $validated['nepali_date']),
            description: $description === '' ? null : $description,
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'person' => $this->person,
            'direction' => $this->direction->value,
            'amount' => $this->amount,
            'description' => $this->description,
            'nepali_date' => $this->nepaliDate->toStorageString(),
            'english_date' => $this->nepaliDate->toAd()->format('Y-m-d'),
        ];
    }
}
