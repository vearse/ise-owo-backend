<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountDeletionCancellationReason: string
{
    case ChangedMind = 'changed_mind';
    case StillNeedAccount = 'still_need_account';
    case SubmittedByMistake = 'submitted_by_mistake';
    case Other = 'other';
    case AdminCancelled = 'admin_cancelled';

    public function label(): string
    {
        return match ($this) {
            self::ChangedMind => 'I changed my mind',
            self::StillNeedAccount => 'I still need my account',
            self::SubmittedByMistake => 'Submitted by mistake',
            self::Other => 'Other',
            self::AdminCancelled => 'Cancelled by support',
        };
    }
}
