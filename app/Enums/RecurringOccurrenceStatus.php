<?php

namespace App\Enums;

enum RecurringOccurrenceStatus: string
{
    case PendingConfirmation = 'pending_confirmation';
    case Confirmed = 'confirmed';
    case Skipped = 'skipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::PendingConfirmation => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Skipped => 'Skipped',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::Failed => 'Failed',
        };
    }
}
