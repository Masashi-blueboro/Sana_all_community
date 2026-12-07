<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PhoneNumber implements ValidationRule
{
    public static function normalize(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', trim((string) $value));

        return $digits === '' ? null : $digits;
    }

    public static function isSearchInput(string $value): bool
    {
        $digits = self::normalize($value);

        return preg_match('/^\+?[0-9\s().-]+$/D', trim($value)) === 1
            && strlen($digits ?? '') >= 7
            && strlen($digits ?? '') <= 15;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || preg_match('/^\+?[0-9\s().-]+$/D', trim($value)) !== 1) {
            $fail(__('Enter a valid phone number.'));

            return;
        }

        $digits = self::normalize($value);
        if (strlen($digits ?? '') < 7 || strlen($digits ?? '') > 15) {
            $fail(__('Phone number must contain between 7 and 15 digits.'));
        }
    }
}
