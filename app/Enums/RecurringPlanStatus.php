<?php

namespace App\Enums;

enum RecurringPlanStatus: string
{
    case PendingArtisan = 'pending_artisan';
    case Active = 'active';
    case Paused = 'paused';
    case Cancelled = 'cancelled';
    case StoppedByArtisan = 'stopped_by_artisan';

    public function label(): string
    {
        return match ($this) {
            self::PendingArtisan => 'Pending artisan',
            self::Active => 'Active',
            self::Paused => 'Paused',
            self::Cancelled => 'Cancelled',
            self::StoppedByArtisan => 'Stopped by artisan',
        };
    }
}
