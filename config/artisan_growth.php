<?php

declare(strict_types=1);

use App\Enums\ArtisanGrowthTier;

/**
 * Single source of truth for artisan growth tiers (no DB table).
 * Keep in sync with plans/PHASES_4_TO_8.md — ARTISAN TIERS.
 *
 * Experience tier (dual path):
 * - Path A: 15+ completed platform jobs (no certificate required).
 * - Path B: 4+ years experience + 1 admin-verified certification (for veterans new to the platform).
 *
 * @see ArtisanGrowthTier
 */
return [
    'schema_version' => 1,

    'experience' => [
        'jobs_path' => 15,
        'years_path' => 4,
        'verified_certifications_path' => 1,
    ],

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
     *     benefits: list<string>,
     *     hints: list<string>
     * }>
     */
    'tiers' => [
        [
            'id'                   => 'Starter',
            'order'                => 1,
            'label'                => 'Starter',
            'icon'                 => 'certificate',
            'summary'              => 'New artisan; first jobs and reviews.',
            'roadmap_description'  => 'The beginning of your professional journey.',
            'requirements'         => [
                ['type' => 'min_jobs',                    'value' => 0],
                ['type' => 'min_rating',                  'value' => 0],
                ['type' => 'min_verified_certifications', 'value' => 0],
            ],
            'benefits'             => [],
            'hints'                => [
                'Complete every job you accept — small jobs count toward Experience at 5 completed jobs.',
                'After each job ask your customer to leave a rating. Strong ratings help you reach Trusted faster.',
                'If you have 4+ years in your trade, upload a vocational certificate for admin review to earn Experience sooner.',
            ],
        ],

        [
            'id'                   => 'Experience',
            'order'                => 2,
            'label'                => 'Experience',
            'icon'                 => 'briefcase',
            'summary'              => 'Proven craft — via platform jobs or verified certification.',
            'roadmap_description'  => 'You have shown real-world experience on or off the platform.',
            'requirements'         => [
                ['type' => 'experience_tier', 'value' => 1],
            ],
            'benefits'             => [
                'Experience badge on your profile',
                'Stronger trust signal for new customers',
            ],
            'hints'                => [
                'Complete 5 jobs on Ise Owo to reach Experience — no certificate required.',
                'Veterans with 4+ years can upload a certificate linked to a service; once admin approves it, you earn Experience.',
                'Keep your availability updated so customers can book you while you grow toward Trusted.',
            ],
        ],

        [
            'id'                   => 'Trusted',
            'order'                => 3,
            'label'                => 'Trusted',
            'icon'                 => 'star',
            'summary'              => 'Established reliability; stronger placement than Experience.',
            'roadmap_description'  => null,
            'requirements'         => [
                ['type' => 'min_jobs',                    'value' => 50],
                ['type' => 'min_rating',                  'value' => 4.0],
                ['type' => 'min_verified_certifications', 'value' => 0],
            ],
            'benefits'             => [
                'Increased profile visibility in search',
                'Trusted badge on profile',
            ],
            'hints'                => [
                'Maintain a 4.0 rating by arriving on time and delivering what you promise.',
                'Aim for repeat customers — returning customers help you hit 25 jobs sooner.',
                'Add certifications for your services to prepare for Pro tier requirements.',
            ],
        ],

        [
            'id'                   => 'Pro',
            'order'                => 4,
            'label'                => 'Pro',
            'icon'                 => 'star',
            'summary'              => 'High volume and quality; certificates required.',
            'roadmap_description'  => null,
            'requirements'         => [
                ['type' => 'min_jobs',                    'value' => 150],
                ['type' => 'min_rating',                  'value' => 4.5],
                ['type' => 'min_verified_certifications', 'value' => 2],
            ],
            'benefits'             => [
                'Featured badge & priority matching (when enabled)',
            ],
            'hints'                => [
                'You need 2 verified certifications to reach Pro — upload vocational certificates for your services.',
                'Maintain a 4.5 rating on every job.',
                'Expand the services you offer to attract more job types.',
            ],
        ],

        [
            'id'                   => 'Elite',
            'order'                => 5,
            'label'                => 'Elite',
            'icon'                 => 'trophy',
            'summary'              => 'Top tier; platform promotes heavily.',
            'roadmap_description'  => null,
            'requirements'         => [
                ['type' => 'min_jobs',                    'value' => 500],
                ['type' => 'min_rating',                  'value' => 4.5],
                ['type' => 'min_verified_certifications', 'value' => 2],
            ],
            'benefits'             => [
                'Top placement & premium badge (when enabled)',
            ],
            'hints'                => [
                'Protect your 4.5 rating by never accepting jobs you cannot complete to a high standard.',
                'Keep certifications current and add new ones as they become available.',
                'Mentor newer artisans — a strong community brings more customers to the platform.',
            ],
        ],
    ],
];
