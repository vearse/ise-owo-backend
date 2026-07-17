<?php

namespace App\Support;

final class Money
{
    public static function ngnToKobo(float|int|string $ngn): int
    {
        $amount = round((float) $ngn, 4);

        return (int) round($amount * 100);
    }

    public static function koboToNgn(int $kobo): float
    {
        return round($kobo / 100, 2);
    }

    /** Display NGN with 2 decimal places (internal storage may use up to 4 dp before kobo conversion). */
    public static function formatNgn(int $kobo): string
    {
        return number_format(self::koboToNgn($kobo), 2, '.', ',');
    }

    public static function roundNgn(float|int|string $ngn): float
    {
        return round((float) $ngn, 4);
    }
}
