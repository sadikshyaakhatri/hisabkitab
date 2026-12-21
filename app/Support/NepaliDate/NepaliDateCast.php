<?php

declare(strict_types=1);

namespace App\Support\NepaliDate;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Casts the stored "YYYY-MM-DD" BS string to a NepaliDate value object.
 *
 * @implements CastsAttributes<NepaliDate, NepaliDate|string>
 */
final class NepaliDateCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?NepaliDate
    {
        if ($value === null) {
            return null;
        }

        return NepaliDate::parse((string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof NepaliDate) {
            return $value->toStorageString();
        }

        if (is_string($value)) {
            return NepaliDate::parse($value)->toStorageString();
        }

        throw new InvalidArgumentException('Nepali date must be a NepaliDate instance or a YYYY-MM-DD string.');
    }
}
