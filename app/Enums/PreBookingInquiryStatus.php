<?php

declare(strict_types=1);

namespace App\Enums;

enum PreBookingInquiryStatus: string
{
    case Active = 'active';
    case Exhausted = 'exhausted';
    case Expired = 'expired';
    case Converted = 'converted';
    case Closed = 'closed';

    /**
     * @return list<string>
     */
    public static function openValues(): array
    {
        return [
            self::Active->value,
            self::Exhausted->value,
        ];
    }
}
