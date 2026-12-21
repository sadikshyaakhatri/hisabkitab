<?php

declare(strict_types=1);

namespace App\Domain\Reports\DTOs;

use App\Domain\Transactions\Enums\PaymentMethod;

/**
 * How much ran through one payment method.
 *
 * `method` is null for transactions recorded before a method was chosen, or
 * added by a one-tap shortcut — shown as "Not recorded" rather than dropped.
 */
final readonly class PaymentMethodSlice
{
    public function __construct(
        public ?PaymentMethod $method,
        public float $amount,
        public float $percentage,
    ) {
    }

    public function label(): string
    {
        return $this->method?->label() ?? 'Not recorded';
    }

    public function colour(): string
    {
        return $this->method?->colour() ?? '#EFE2D0';
    }

    public function iconColour(): string
    {
        return $this->method?->iconColour() ?? '#9C93A6';
    }

    public function icon(): string
    {
        return $this->method?->icon() ?? 'circle-alert';
    }
}
