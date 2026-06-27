<?php

declare(strict_types=1);

namespace App\Enums;

enum ChatSystemMessageKey: string
{
    case JobAccepted = 'job.accepted';
    case ArtisanOnTheWay = 'artisan.on_the_way';
    case ArtisanArrived = 'artisan.arrived';
    case JobStarted = 'job.started';
    case JobCompleted = 'job.completed';
    case ChatWindDown = 'conversation.wind_down';
    case DisputeOpened = 'dispute.opened';
    case DisputeResolved = 'dispute.resolved';
    case ConversationClosed = 'conversation.closed';
    case ArtisanChanged = 'artisan.changed';
}
