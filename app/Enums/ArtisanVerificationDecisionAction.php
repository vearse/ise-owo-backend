<?php

declare(strict_types=1);

namespace App\Enums;

enum ArtisanVerificationDecisionAction: string
{
    case Approve = 'approve';
    case Reject = 'reject';
    case RequestChanges = 'request_changes';
}
