<?php

declare(strict_types=1);

namespace App\Support\NepaliDate\Rules;

use App\Support\NepaliDate\NepaliDate;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Throwable;

/**
 * Accepts a "YYYY-MM-DD" Bikram Sambat date that actually exists.
 */
final class ValidNepaliDate implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Please pick a valid Nepali date.');

            return;
        }

        try {
            NepaliDate::parse($value);
        } catch (Throwable) {
            $fail('Please pick a valid Nepali date (for example 2083-06-07).');
        }
    }
}
