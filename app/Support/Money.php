<?php

namespace App\Support;

final class Money
{
    public static function ngnToKobo(float|int|string $ngn): int
    {
        $amount = round((float) $ngn, 2);

        return (int) round($amount * 100);
    }

    public static function koboToNgn(int $kobo): float
    {
        return round($kobo / 100, 2);
    }

    public static function formatNgn(int $kobo): string
    {
        return number_format(self::koboToNgn($kobo), 2, '.', ',');
    }
}
