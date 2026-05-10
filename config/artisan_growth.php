<?php

declare(strict_types=1);
use App\Enums\ArtisanGrowthTier;

/**
 * Single source of truth for artisan growth tiers (no DB table).
 * Keep in sync with plans/PHASES_4_TO_8.md — ARTISAN TIERS.
 *
 * @see ArtisanGrowthTier
 */
return [
    'schema_version' => 1,

    /**
     * Ordered ascending by `order`. Each `id` must match ArtisanGrowthTier case value.
     *
     * @var list<array{
     *     id: string,
     *     order: int,
     *     label: string,
     *     icon: string,
     *     summary: string,
     *     roadmap_description: string|null,
     *     requirements: list<array{type: string, value: int|float}>,
     *     benefits: list<string>
     * }>
     */
    'tiers' => [
        [
            'id' => 'Starter',
            'order' => 1,
            'label' => 'Starter',
            'icon' => 'certificate',
            'summary' => 'New artisan; first jobs and reviews.',
            'roadmap_description' => 'The beginning of your professional journey.',
            'requirements' => [
                ['type' => 'min_jobs', 'value' => 0],
                ['type' => 'min_rating', 'value' => 0],
                ['type' => 'min_certifications', 'value' => 0],
            ],
            'benefits' => [],
        ],
        [
            'id' => 'Trusted',
            'order' => 2,
            'label' => 'Trusted',
            'icon' => 'star',
            'summary' => 'Established reliability; stronger placement than Starter.',
            'roadmap_description' => null,
            'requirements' => [
                ['type' => 'min_jobs', 'value' => 25],
                ['type' => 'min_rating', 'value' => 4.0],
                ['type' => 'min_certifications', 'value' => 0],
            ],
            'benefits' => [
                'Increased profile visibility in search',
                'Trusted badge on profile',
            ],
        ],
        [
            'id' => 'Pro',
            'order' => 3,
            'label' => 'Pro',
            'icon' => 'star',
            'summary' => 'High volume and quality; certificates required.',
            'roadmap_description' => null,
            'requirements' => [
                ['type' => 'min_jobs', 'value' => 100],
                ['type' => 'min_rating', 'value' => 4.5],
                ['type' => 'min_certifications', 'value' => 2],
            ],
            'benefits' => [
                'Featured badge & priority matching (when enabled)',
            ],
        ],
        [
            'id' => 'Elite',
            'order' => 4,
            'label' => 'Elite',
            'icon' => 'trophy',
            'summary' => 'Top tier; platform promotes heavily.',
            'roadmap_description' => null,
            'requirements' => [
                ['type' => 'min_jobs', 'value' => 500],
                ['type' => 'min_rating', 'value' => 4.8],
                ['type' => 'min_certifications', 'value' => 2],
            ],
            'benefits' => [
                'Top placement & premium badge (when enabled)',
            ],
        ],
    ],
];
