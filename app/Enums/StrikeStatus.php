<?php

namespace App\Enums;

enum StrikeStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Cleared = 'cleared';
}
