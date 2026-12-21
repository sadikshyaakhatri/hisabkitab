<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Enums;

/**
 * How the money actually moved.
 *
 * Answers "where is my money sitting?" — and is the groundwork any statement
 * import would need, since every imported row arrives from a known source.
 */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case Esewa = 'esewa';
    case Khalti = 'khalti';
    case ConnectIps = 'connect_ips';
    case Bank = 'bank';
    case Card = 'card';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Esewa => 'eSewa',
            self::Khalti => 'Khalti',
            self::ConnectIps => 'connectIPS',
            self::Bank => 'Bank transfer',
            self::Card => 'Card',
            self::Other => 'Other',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Cash => 'banknote',
            self::Esewa, self::Khalti => 'smartphone',
            self::ConnectIps => 'landmark',
            self::Bank => 'landmark',
            self::Card => 'credit-card',
            self::Other => 'ellipsis',
        };
    }

    public function colour(): string
    {
        return match ($this) {
            self::Cash => '#A8D8B9',
            self::Esewa => '#C6E2B5',
            self::Khalti => '#D8CCF0',
            self::ConnectIps => '#BDE0FE',
            self::Bank => '#B7D3F2',
            self::Card => '#FFC2D1',
            self::Other => '#E4D9F5',
        };
    }

    /** Deeper shade for the icon glyph, which the pastel fill is too light for. */
    public function iconColour(): string
    {
        return match ($this) {
            self::Cash => '#4E9168',
            self::Esewa => '#6B9B45',
            self::Khalti => '#7159B5',
            self::ConnectIps => '#3B7DC4',
            self::Bank => '#3F7BB8',
            self::Card => '#C4547E',
            self::Other => '#7C6BA8',
        };
    }

    /** True for the Nepali digital wallets, grouped in the breakdown. */
    public function isWallet(): bool
    {
        return in_array($this, [self::Esewa, self::Khalti, self::ConnectIps], true);
    }

    /** @return array<int, self> */
    public static function all(): array
    {
        return self::cases();
    }
}
