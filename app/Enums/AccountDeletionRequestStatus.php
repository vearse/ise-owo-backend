<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountDeletionRequestStatus: string
{
    case Pending = 'pending';
    case Processed = 'processed';
    case Cancelled = 'cancelled';
}
