<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Identity only — thresholds live in config/artisan_growth.php.
 */
enum ArtisanGrowthTier: string
{
    case Starter = 'Starter';
    case Trusted = 'Trusted';
    case Pro = 'Pro';
    case Elite = 'Elite';

    /**
     * @return list<self>
     */
    public static function ordered(): array
    {
        return [self::Starter, self::Trusted, self::Pro, self::Elite];
    }
}
