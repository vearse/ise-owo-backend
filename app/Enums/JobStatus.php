<?php

namespace App\Enums;

enum JobStatus: string
{
    case Pending = 'pending';
    case Dispatching = 'dispatching';
    case Accepted = 'accepted';
    case OnTheWay = 'on_the_way';
    case ArtisanArrived = 'artisan_arrived';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Disputed = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Dispatching => 'Dispatching',
            self::Accepted => 'Accepted',
            self::OnTheWay => 'On the Way',
            self::ArtisanArrived => 'Artisan Arrived',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::Disputed => 'Disputed',
        };
    }

    
}
