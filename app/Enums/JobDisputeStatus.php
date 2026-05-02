<?php

declare(strict_types=1);

namespace App\Enums;

enum JobDisputeStatus: string
{
    case Open = 'open';
    case UnderReview = 'under_review';
    case Resolved = 'resolved';
    case Escalated = 'escalated';
}
