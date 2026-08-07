<?php

declare(strict_types=1);

namespace App\Enums;

enum ShowcaseVideoStatus: string
{
    case Processing = 'processing';
    case Active = 'active';
    case Portfolio = 'portfolio';
    case Removed = 'removed';
    case Failed = 'failed';
}
