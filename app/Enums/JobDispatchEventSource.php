<?php

declare(strict_types=1);

namespace App\Enums;

enum JobDispatchEventSource: string
{
    case Auto = 'auto';
    case Manual = 'manual';
    case System = 'system';
}
