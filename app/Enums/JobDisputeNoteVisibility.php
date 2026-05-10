<?php

declare(strict_types=1);

namespace App\Enums;

enum JobDisputeNoteVisibility: string
{
    case Internal = 'internal';
    case Parties = 'parties';
}
