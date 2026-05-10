<?php

declare(strict_types=1);

namespace App\Enums;

enum JobLifecyclePhase: string
{
    case Draft = 'draft';
    case Queued = 'queued';
    case Assigned = 'assigned';
    case Accepted = 'accepted';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Disputed = 'disputed';
}
