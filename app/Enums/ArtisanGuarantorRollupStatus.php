<?php

declare(strict_types=1);

namespace App\Enums;

enum ArtisanGuarantorRollupStatus: string
{
    case Incomplete = 'incomplete';
    case Pending = 'pending';
    case Verified = 'verified';
    case ActionRequired = 'action_required';

    public function label(): string
    {
        return match ($this) {
            self::Incomplete => 'Incomplete',
            self::Pending => 'Pending',
            self::Verified => 'Verified',
            self::ActionRequired => 'Action Required',
        };
    }
}
