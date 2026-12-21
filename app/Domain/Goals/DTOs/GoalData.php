<?php

declare(strict_types=1);

namespace App\Domain\Goals\DTOs;

use App\Support\NepaliDate\NepaliDate;
use Illuminate\Http\Request;

/**
 * Validated data needed to create a savings goal.
 */
final readonly class GoalData
{
    public function __construct(
        public string $name,
        public float $targetAmount,
        public NepaliDate $targetDate,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        return new self(
            name: trim((string) $validated['name']),
            targetAmount: (float) $validated['target_amount'],
            targetDate: NepaliDate::parse((string) $validated['target_nepali_date']),
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'target_amount' => $this->targetAmount,
            'target_nepali_date' => $this->targetDate->toStorageString(),
            'target_english_date' => $this->targetDate->toAd()->format('Y-m-d'),
        ];
    }
}
