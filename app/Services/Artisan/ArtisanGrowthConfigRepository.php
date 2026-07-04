<?php

declare(strict_types=1);

namespace App\Services\Artisan;

use App\Enums\ArtisanGrowthTier;
use InvalidArgumentException;

/**
 * Loads and validates {@see config('artisan_growth')}.
 */
final class ArtisanGrowthConfigRepository
{
    private const ALLOWED_REQUIREMENT_TYPES = [
        'min_jobs',
        'min_rating',
        'min_certifications',
        'min_verified_certifications',
        'min_years_experience',
        'experience_tier',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function tiers(): array
    {
        $tiers = config('artisan_growth.tiers');
        if (! is_array($tiers)) {
            throw new InvalidArgumentException('artisan_growth.tiers must be an array.');
        }

        return $tiers;
    }

    public function schemaVersion(): int
    {
        $v = config('artisan_growth.schema_version');
        if (! is_int($v)) {
            throw new InvalidArgumentException('artisan_growth.schema_version must be int.');
        }

        return $v;
    }

    public function assertValid(): void
    {
        $tiers = $this->tiers();
        $expected = ArtisanGrowthTier::cases();
        if (count($tiers) !== count($expected)) {
            throw new InvalidArgumentException('artisan_growth.tiers count must match ArtisanGrowthTier cases.');
        }

        $seenOrders = [];
        $seenIds = [];
        foreach ($tiers as $row) {
            if (! is_array($row)) {
                throw new InvalidArgumentException('Each tier must be an array.');
            }
            $id = $row['id'] ?? null;
            if (! is_string($id) || ArtisanGrowthTier::tryFrom($id) === null) {
                throw new InvalidArgumentException('Invalid tier id: '.json_encode($id));
            }
            if (isset($seenIds[$id])) {
                throw new InvalidArgumentException('Duplicate tier id: '.$id);
            }
            $seenIds[$id] = true;

            $order = $row['order'] ?? null;
            if (! is_int($order)) {
                throw new InvalidArgumentException('Tier order must be int for '.$id);
            }
            if (isset($seenOrders[$order])) {
                throw new InvalidArgumentException('Duplicate tier order: '.$order);
            }
            $seenOrders[$order] = true;

            foreach (['label', 'icon', 'summary'] as $key) {
                if (! isset($row[$key]) || ! is_string($row[$key]) || $row[$key] === '') {
                    throw new InvalidArgumentException("Tier {$id} missing non-empty string {$key}");
                }
            }
            if (array_key_exists('roadmap_description', $row) && $row['roadmap_description'] !== null && ! is_string($row['roadmap_description'])) {
                throw new InvalidArgumentException("Tier {$id} roadmap_description must be string or null");
            }
            if (! isset($row['benefits']) || ! is_array($row['benefits'])) {
                throw new InvalidArgumentException("Tier {$id} benefits must be array");
            }
            foreach ($row['benefits'] as $b) {
                if (! is_string($b)) {
                    throw new InvalidArgumentException("Tier {$id} benefits must be strings");
                }
            }
            if (! isset($row['requirements']) || ! is_array($row['requirements'])) {
                throw new InvalidArgumentException("Tier {$id} requirements must be array");
            }
            foreach ($row['requirements'] as $req) {
                if (! is_array($req)) {
                    throw new InvalidArgumentException("Tier {$id} requirement must be object-shaped array");
                }
                $type = $req['type'] ?? null;
                $value = $req['value'] ?? null;
                if (! is_string($type) || ! in_array($type, self::ALLOWED_REQUIREMENT_TYPES, true)) {
                    throw new InvalidArgumentException("Tier {$id} invalid requirement type: ".json_encode($type));
                }
                if (! is_int($value) && ! is_float($value)) {
                    throw new InvalidArgumentException("Tier {$id} requirement value must be number");
                }
                $fv = (float) $value;
                if ($fv < 0) {
                    throw new InvalidArgumentException("Tier {$id} requirement value must be >= 0");
                }
                if ($type === 'min_rating' && $fv > 5.0) {
                    throw new InvalidArgumentException("Tier {$id} min_rating must be <= 5");
                }
            }
        }

        $orders = array_keys($seenOrders);
        sort($orders);
        $expectedOrders = range(1, count($expected));
        if ($orders !== $expectedOrders) {
            throw new InvalidArgumentException('Tier orders must be contiguous 1..'.count($expected).', got: '.json_encode($orders));
        }
    }
}
