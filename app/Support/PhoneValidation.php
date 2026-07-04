<?php

namespace App\Support;

use Propaganistas\LaravelPhone\Rules\Phone;

final class PhoneValidation
{
    public const MESSAGE = 'Enter a valid Nigerian mobile number (e.g. 08012345678 or +2348012345678).';

    /**
     * Valid international mobile numbers (E.164-friendly input from clients).
     */
    public static function mobileInternational(): Phone
    {
        return (new Phone)->international()->mobile();
    }

    /**
     * @return array<string, string>
     */
    public static function attributeMessages(string $attribute = 'phone'): array
    {
        return [
            $attribute => self::MESSAGE,
            "{$attribute}.required" => $attribute === 'phone'
                ? 'Phone number is required.'
                : 'This field is required.',
        ];
    }
}
