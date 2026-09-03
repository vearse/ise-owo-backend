<?php

declare(strict_types=1);

namespace App\Enums;

enum ArtisanGuarantorType: string
{
    case FamilyMember = 'family_member';
    case Friend = 'friend';
    case Employer = 'employer';
    case Colleague = 'colleague';
    case BusinessAssociate = 'business_associate';
    case CommunityLeader = 'community_leader';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::FamilyMember => 'Family Member',
            self::Friend => 'Friend',
            self::Employer => 'Employer',
            self::Colleague => 'Colleague',
            self::BusinessAssociate => 'Business Associate',
            self::CommunityLeader => 'Community Leader',
            self::Other => 'Other',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
