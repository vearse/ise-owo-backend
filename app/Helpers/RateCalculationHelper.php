<?php

namespace App\Helpers;

/**
 * RateCalculationHelper
 * 
 * Handles rate calculations based on hours worked with tiered multipliers.
 * Pricing structure:
 * - 0-4 hours: 1.0x (100%)
 * - 4-6 hours: 0.95x (95%)
 * - 6-8 hours: 0.9x (90%)
 * - 8-10 hours: 0.85x (85%)
 * 
 */
class RateCalculationHelper
{
    /**
     * Get the rate multiplier based on hours worked
     * 
     * @param float $hours Hours worked
     * @return float Rate multiplier
     */
    public static function getMultiplier(float $hours): float
    {
        return match (true) {
            $hours <= 4 => 1.0,
            $hours <= 6 => 0.95,
            $hours <= 8 => 0.9,
            $hours <= 10 => 0.85,
            default => 0.85, // Cap at 0.85 for hours beyond 10
        };
    }

    /**
     * Calculate effective rate based on base rate and hours
     * 
     * @param float $baseRate Base rate per hour
     * @param float $hours Hours worked
     * @return float Effective rate (base rate × multiplier)
     */
    public static function calculateEffectiveRate(float $baseRate, float $hours): float
    {
        return round($baseRate * self::getMultiplier($hours), 2);
    }

    /**
     * Calculate total cost based on base rate and hours
     * 
     * @param float $baseRate Base rate per hour
     * @param float $hours Hours worked
     * @return float Total cost
     */
    public static function calculateTotalCost(float $baseRate, float $hours): float
    {
        return round(self::calculateEffectiveRate($baseRate, $hours) * $hours, 2);
    }

    /**
     * Get pricing tier info for given hours
     * 
     * @param float $hours Hours worked
     * @return array Tier details including multiplier and range
     */
    public static function getTierInfo(float $hours): array
    {
        $multiplier = self::getMultiplier($hours);
        
        return match ($multiplier) {
            1.0 => [
                'tier' => 'standard',
                'range' => '0-4 hours',
                'multiplier' => 1.0,
                'description' => 'Standard rate (100%)',
            ],
            0.95 => [
                'tier' => 'discount_1',
                'range' => '4-6 hours',
                'multiplier' => 0.95,
                'description' => 'First discount (95%)',
            ],
            0.9 => [
                'tier' => 'discount_2',
                'range' => '6-8 hours',
                'multiplier' => 0.9,
                'description' => 'Second discount (90%)',
            ],
            0.85 => [
                'tier' => 'discount_3',
                'range' => '8-10+ hours',
                'multiplier' => 0.85,
                'description' => 'Premium discount (85%)',
            ],
        };
    }
}
