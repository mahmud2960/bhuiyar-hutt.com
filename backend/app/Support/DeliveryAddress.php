<?php

namespace App\Support;

use Illuminate\Contracts\Validation\Rule;

class DeliveryAddress implements Rule
{
    public static function rules(): array
    {
        return ['bail', 'required', 'string', 'max:2000', new self];
    }

    public function passes($attribute, $value): bool
    {
        if (! is_string($value) || ! preg_match('/\p{L}/u', $value)) {
            return false;
        }

        $parts = preg_split('/[\s\p{Z}\x{FEFF},;،，।]+/u', mb_strtolower($value, 'UTF-8'));
        $distinct = [];
        foreach ($parts ?: [] as $part) {
            $part = preg_replace('/[^\p{L}\p{M}\p{N}]/u', '', $part);
            if (preg_match('/[\p{L}\p{N}]/u', $part)) {
                $distinct[$part] = true;
            }
        }

        return count($distinct) >= 3;
    }

    public function message(): string
    {
        return 'আপনার সঠিক ঠিকানা লিখুন।';
    }
}
