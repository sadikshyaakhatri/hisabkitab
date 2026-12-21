<?php

declare(strict_types=1);

namespace App\Domain\Households\Enums;

enum HouseholdRole: string
{
    case Owner = 'owner';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Member => 'Member',
        };
    }
}
