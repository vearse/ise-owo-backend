<?php

namespace App\Enums;

enum CancellationReasonCode: string
{
    case ChangedMind = 'changed_mind';
    case ScheduleConflict = 'schedule_conflict';
    case FoundAlternative = 'found_alternative';
    case Pricing = 'pricing';
    case ArtisanUnavailable = 'artisan_unavailable';
    case DispatchTimeout = 'dispatch_timeout';
    case ArtisanScheduleConflict = 'artisan_schedule_conflict';
    case ArtisanCannotComplete = 'artisan_cannot_complete';
    case ArtisanEmergency = 'artisan_emergency';
    case Other = 'other';
}
