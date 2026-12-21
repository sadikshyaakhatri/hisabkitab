<?php

declare(strict_types=1);

namespace App\Domain\Debts\Enums;

enum DebtDirection: string
{
    /** You gave the money out; they owe you. */
    case Lent = 'lent';

    /** You took the money; you owe them. */
    case Borrowed = 'borrowed';

    public function label(): string
    {
        return match ($this) {
            self::Lent => 'Lent out',
            self::Borrowed => 'Borrowed',
        };
    }

    /** Phrased from the user's side, for headings and totals. */
    public function standing(): string
    {
        return match ($this) {
            self::Lent => "You're owed",
            self::Borrowed => 'You owe',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Lent => 'arrow-up-right',
            self::Borrowed => 'arrow-down-left',
        };
    }

    /** What settling this means: they pay you back, or you pay them back. */
    public function repaymentLabel(): string
    {
        return match ($this) {
            self::Lent => 'Record a repayment received',
            self::Borrowed => 'Record a repayment made',
        };
    }

    /** @return array<int, self> */
    public static function all(): array
    {
        return self::cases();
    }
}
