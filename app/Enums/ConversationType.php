<?php

declare(strict_types=1);

namespace App\Enums;

enum ConversationType: string
{
    case Job = 'job';
    case PreBooking = 'pre_booking';
}
