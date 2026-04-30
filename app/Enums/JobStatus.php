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
}
