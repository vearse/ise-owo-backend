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
                ['type' => 'min_jobs',           'value' => 0],
                ['type' => 'min_rating',         'value' => 0],
                ['type' => 'min_certifications', 'value' => 0],
            ],
            'benefits'             => [],

            /*
             * Hints — what a Starter should focus on to reach Trusted.
             * Target: 25 jobs + 4.0 rating.
             */
            'hints'                => [
                'Complete every job you accept — even small ones count towards your 25 jobs needed to reach Trusted.',
                'After each job ask your customer to leave a rating. A 4.0 average is required and every review moves you closer.',
                'Share your Snitch profile link with friends, family and past customers to attract your first bookings faster.',
            ],
        ],

        [
            'id'                   => 'Trusted',
            'order'                => 2,
            'label'                => 'Trusted',
            'icon'                 => 'star',
            'summary'              => 'Established reliability; stronger placement than Starter.',
            'roadmap_description'  => null,
            'requirements'         => [
                ['type' => 'min_jobs',           'value' => 25],
                ['type' => 'min_rating',         'value' => 4.0],
                ['type' => 'min_certifications', 'value' => 0],
            ],
            'benefits'             => [
                'Increased profile visibility in search',
                'Trusted badge on profile',
            ],

            /*
             * Hints — what a Trusted artisan should focus on to reach Pro.
             * Target: 100 jobs + 4.5 rating + 2 certifications.
             */
            'hints'                => [
                'You need 2 certifications to reach Pro — start your first vocational certification now while continuing to take jobs.',
                'Maintain a 4.5 rating by arriving on time, communicating clearly and always delivering what the job description promises.',
                'Aim for repeat customers — a returning customer books faster, rates higher and helps you hit 100 jobs sooner.',
            ],
        ],

        [
            'id'                   => 'Pro',
            'order'                => 3,
            'label'                => 'Pro',
            'icon'                 => 'star',
            'summary'              => 'High volume and quality; certificates required.',
            'roadmap_description'  => null,
            'requirements'         => [
                ['type' => 'min_jobs',           'value' => 100],
                ['type' => 'min_rating',         'value' => 4.5],
                ['type' => 'min_certifications', 'value' => 2],
            ],
            'benefits'             => [
                'Featured badge & priority matching (when enabled)',
            ],

            /*
             * Hints — what a Pro artisan should focus on to reach Elite.
             * Target: 500 jobs + 4.8 rating + 2 certifications.
             */
            'hints'                => [
                'You need 500 jobs to reach Elite — stay consistent, keep your availability up to date and never miss a scheduled job.',
                'A 4.8 rating is a high bar. Go beyond the job description on every visit — small extras like tidying up after yourself make a big difference.',
                'Expand the services you offer on your profile to attract more job types and reach 500 jobs faster.',
            ],
        ],

        [
            'id'                   => 'Elite',
            'order'                => 4,
            'label'                => 'Elite',
            'icon'                 => 'trophy',
            'summary'              => 'Top tier; platform promotes heavily.',
            'roadmap_description'  => null,
            'requirements'         => [
                ['type' => 'min_jobs',           'value' => 500],
                ['type' => 'min_rating',         'value' => 4.8],
                ['type' => 'min_certifications', 'value' => 2],
            ],
            'benefits'             => [
                'Top placement & premium badge (when enabled)',
            ],

            /*
             * Hints — what an Elite artisan should focus on to stay at the top.
             * No next tier — focus is on maintaining status.
             */
            'hints'                => [
                'You are at the top — protect your 4.8 rating by never accepting jobs you cannot complete to a high standard.',
                'Mentor newer artisans in your trade. A strong Snitch community keeps more customers on the platform and more jobs coming your way.',
                'Keep your certifications current and add new ones as they become available — Elite artisans set the standard on Snitch.',
            ],
        ],
    ],
];