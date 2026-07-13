<?php

namespace App\Enums;

enum PayoutSpeed: string
{
    case Instant = 'instant';
    case Standard = 'standard';
}
