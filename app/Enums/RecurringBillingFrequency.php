<?php

namespace App\Enums;

enum RecurringBillingFrequency: string
{
    case PerOccurrence = 'per_occurrence';
    case Weekly = 'weekly';
    case Monthly = 'monthly';

    public function label(): string
    {
        return match ($this) {
            self::PerOccurrence => 'Pay per billing period',
            self::Weekly => 'Pay weekly',
            self::Monthly => 'Pay monthly',
        };
    }
}
