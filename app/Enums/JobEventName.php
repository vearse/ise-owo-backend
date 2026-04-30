<?php

namespace App\Enums;

enum JobEventName: string
{
    case JobCreated = 'job_created';
    case DraftSaved = 'draft_saved';
    case Published = 'published';
    case BroadcastStarted = 'broadcast_started';
    case DispatchSent = 'dispatch_sent';
    case DispatchAccepted = 'dispatch_accepted';
    case DispatchRejected = 'dispatch_rejected';
    case DispatchExpired = 'dispatch_expired';
    case DispatchCancelled = 'dispatch_cancelled';
    case Assigned = 'assigned';
    case Rescheduled = 'rescheduled';
    case StatusChanged = 'status_changed';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
    case ReviewSubmitted = 'review_submitted';
    case ArtisanArrived = 'artisan_arrived';
}
