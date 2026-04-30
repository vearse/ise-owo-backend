<?php

namespace App\Support;

use Propaganistas\LaravelPhone\PhoneNumber;

final class NigerianPhoneNormalizer
{
    /**
     * Normalize to E.164. Prefer full international input (+…); otherwise assume Nigeria for national-style entry.
     */
    public static function normalize(string $input): string
    {
        $input = trim($input);

        try {
            if (str_starts_with($input, '+')) {
                return (new PhoneNumber($input))->formatE164();
            }

            return (new PhoneNumber($input, 'NG'))->formatE164();
        } catch (\Throwable) {
            $digits = preg_replace('/\D+/', '', $input) ?? '';
            if (str_starts_with($digits, '0')) {
                $digits = '234'.substr($digits, 1);
            }
            if (! str_starts_with($digits, '234')) {
                $digits = '234'.$digits;
            }

            return '+'.$digits;
        }
    }
}
