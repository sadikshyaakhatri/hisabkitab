<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Enums;

enum TransactionType: string
{
    case Income = 'income';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Income',
            self::Expense => 'Expense',
        };
    }

    /** Lucide icon name, rendered by the x-icon component. */
    public function icon(): string
    {
        return match ($this) {
            self::Income => 'arrow-down-left',
            self::Expense => 'arrow-up-right',
        };
    }

    /** Sign used when rendering an amount, e.g. "+ Rs. 5,000". */
    public function sign(): string
    {
        return match ($this) {
            self::Income => '+',
            self::Expense => '-',
        };
    }

    /** @return array<int, self> */
    public static function all(): array
    {
        return self::cases();
    }
}
