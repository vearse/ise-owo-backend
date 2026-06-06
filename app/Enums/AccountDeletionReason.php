<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountDeletionReason: string
{
    case NoLongerNeed = 'no_longer_need';
    case PrivacyConcerns = 'privacy_concerns';
    case DuplicateAccount = 'duplicate_account';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::NoLongerNeed => 'I no longer need the app',
            self::PrivacyConcerns => 'Privacy concerns',
            self::DuplicateAccount => 'I have a duplicate account',
            self::Other => 'Other',
        };
    }
}
