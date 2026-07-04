<?php

namespace App\Enums;

enum RecurringOccurrenceActionType: string
{
    case Break = 'break';
    case Unavailable = 'unavailable';
}
