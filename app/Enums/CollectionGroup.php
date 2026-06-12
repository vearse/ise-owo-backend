<?php

namespace App\Enums;

enum CollectionGroup: string
{
    case Moving = 'moving';
    case Events = 'events';
    case HomeSetup = 'home_setup';
    case Maintenance = 'maintenance';
    case Seasonal = 'seasonal';
    case Care = 'care';
    case Emergency = 'emergency';
    case PersonalCare = 'personal_care';
    case Business = 'business';
    case Personal = 'personal';
    case Automotive = 'automotive';
    case HomeProperty = 'home_property';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::Moving => 'Moving',
            self::Events => 'Events',
            self::HomeSetup => 'Home Setup',
            self::Maintenance => 'Maintenance',
            self::Seasonal => 'Seasonal',
            self::Care => 'Care',
            self::Emergency => 'Emergency',
            self::PersonalCare => 'Personal Care',
            self::Business => 'Business',
            self::Personal => 'Personal',
            self::Automotive => 'Automotive',
            self::HomeProperty => 'Home Property',
            self::General => 'General',
        };
    }

    public static function tryFromGroup(?string $group): ?self
    {
        if ($group === null || $group === '') {
            return null;
        }

        return self::tryFrom($group);
    }

    /**
     * Groups surfaced as filter chips on mobile (Create Collection).
     *
     * @return list<self>
     */
    public static function filterChips(): array
    {
        return [
            self::Moving,
            self::Events,
            self::HomeSetup,
            self::Maintenance,
        ];
    }
}
