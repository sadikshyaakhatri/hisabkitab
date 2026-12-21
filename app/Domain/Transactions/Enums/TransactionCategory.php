<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Enums;

enum TransactionCategory: string
{
    case Salary = 'salary';
    case Freelance = 'freelance';
    case Remittance = 'remittance';
    case Gift = 'gift';
    case OtherIncome = 'other_income';

    case Food = 'food';
    case Transportation = 'transportation';
    case Shopping = 'shopping';
    case Bills = 'bills';
    case Entertainment = 'entertainment';
    case Health = 'health';
    case Education = 'education';
    case Coffee = 'coffee';
    case OtherExpense = 'other_expense';

    public function label(): string
    {
        return match ($this) {
            self::Salary => 'Salary',
            self::Freelance => 'Freelance',
            self::Remittance => 'Remittance',
            self::Gift => 'Gift',
            self::OtherIncome => 'Other income',
            self::Food => 'Food',
            self::Transportation => 'Transport',
            self::Shopping => 'Shopping',
            self::Bills => 'Bills',
            self::Entertainment => 'Entertainment',
            self::Health => 'Health',
            self::Education => 'Education',
            self::Coffee => 'Coffee',
            self::OtherExpense => 'Other',
        };
    }

    /** Lucide icon name, rendered by the x-icon component. */
    public function icon(): string
    {
        return match ($this) {
            self::Salary => 'briefcase-business',
            self::Freelance => 'laptop',
            self::Remittance => 'plane',
            self::Gift => 'gift',
            self::OtherIncome => 'banknote',
            self::Food => 'utensils',
            self::Transportation => 'bus',
            self::Shopping => 'shopping-bag',
            self::Bills => 'receipt',
            self::Entertainment => 'gamepad-2',
            self::Health => 'pill',
            self::Education => 'graduation-cap',
            self::Coffee => 'coffee',
            self::OtherExpense => 'ellipsis',
        };
    }

    public function type(): TransactionType
    {
        return match ($this) {
            self::Salary, self::Freelance, self::Remittance, self::Gift, self::OtherIncome => TransactionType::Income,
            default => TransactionType::Expense,
        };
    }

    /** Pastel fill used for chart segments and chip backgrounds. */
    public function colour(): string
    {
        return match ($this) {
            self::Salary => '#A8D8B9',
            self::Freelance => '#B7D3F2',
            self::Remittance => '#E2D9F6',
            self::Gift => '#F7C8D8',
            self::OtherIncome => '#FBE7A1',
            self::Food => '#FFD6A5',
            self::Transportation => '#BDE0FE',
            self::Shopping => '#FFC2D1',
            self::Bills => '#D8CCF0',
            self::Entertainment => '#C6E2B5',
            self::Health => '#FFB5A7',
            self::Education => '#A9DEF9',
            self::Coffee => '#E8C9A0',
            self::OtherExpense => '#E4D9F5',
        };
    }

    /**
     * A deeper shade of the same hue, for the icon glyph itself — the pastel
     * fill is too light to read as a line icon.
     */
    public function iconColour(): string
    {
        return match ($this) {
            self::Salary => '#4E9168',
            self::Freelance => '#3F7BB8',
            self::Remittance => '#5B4694',
            self::Gift => '#C4628C',
            self::OtherIncome => '#B08D1E',
            self::Food => '#C4762E',
            self::Transportation => '#3B7DC4',
            self::Shopping => '#C4547E',
            self::Bills => '#7159B5',
            self::Entertainment => '#6B9B45',
            self::Health => '#C45A4A',
            self::Education => '#2F86B5',
            self::Coffee => '#9C7238',
            self::OtherExpense => '#7C6BA8',
        };
    }

    /** @return array<int, self> */
    public static function forType(TransactionType $type): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $category): bool => $category->type() === $type,
        ));
    }
}
