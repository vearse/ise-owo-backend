<?php

namespace App\Support;

use Propaganistas\LaravelPhone\Rules\Phone;

final class PhoneValidation
{
    /**
     * Valid international mobile numbers (E.164-friendly input from clients).
     */
    public static function mobileInternational(): Phone
    {
        return (new Phone)->international()->mobile();
    }
}
