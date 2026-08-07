<?php

namespace Database\Seeders;

use App\Enums\UserType;
use App\Models\ArtisanCertification;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use App\Models\UserLocation;
use App\Models\UserKyc;
use Database\Seeders\Concerns\GuardsAgainstProductionDemoSeed;
use Illuminate\Database\Seeder;

/**
 * Test users for local / QA: 5 customers + 8 artisans in different states.
 * Phones are full Nigerian mobile E.164 (+234 + 10 digits), e.g. +2349010000001 or 09010000001.
 * Password for every seeded user: password
 *
 * Run: php artisan db:seed --class=DemoUsersSeeder
 * Optional jobs: php artisan db:seed --class=DemoJobsSeeder
 * Optional showcase clips: php artisan db:seed --class=DemoShowcaseSeeder
 * Requires: CountrySeeder, StateLgaSeeder, ServiceCategorySeeder (see DatabaseSeeder).
 */
class DemoUsersSeeder extends Seeder
{
    use GuardsAgainstProductionDemoSeed;

    private const PASSWORD = 'password';

    /**
     * Previous seeder used 9-digit NSN (invalid). Map old stored phones → current E.164.
     *
     * @var array<string, string>
     */
    private const LEGACY_PHONE_MAP = [
        '+234901000001' => '+2349010000001',
        '+234901000002' => '+2349010000002',
        '+234901000003' => '+2349010000003',
        '+234901000004' => '+2349010000004',
        '+234901000005' => '+2349010000005',
        '+234902000001' => '+2349020000001',
        '+234902000002' => '+2349020000002',
        '+234902000003' => '+2349020000003',
        '+234902000004' => '+2349020000004',
        '+234902000005' => '+2349020000005',
        '+234902000006' => '+2349020000006',
        '+234902000007' => '+2349020000007',
        '+234902000008' => '+2349020000008',
        '+234902000101' => '+2349020000101',
        '+234902000102' => '+2349020000102',
        '+234902000103' => '+2349020000103',
        '+234902000104' => '+2349020000104',
        '+234902000105' => '+2349020000105',
        '+234902000106' => '+2349020000106',
    ];

    public function run(): void
    {
        if ($this->abortIfProductionDemoSeedDisabled()) {
            return;
        }

        $this->migrateLegacyDemoPhones();
        $country = Country::query()->where('code', 'NG')->first();
        if (! $country) {
            $this->command->error('Run CountrySeeder first.');

            return;
        }

        $lagos = State::query()->where('country_id', $country->id)->where('name', 'Lagos')->first();
        if (! $lagos) {
            $this->command->error('Lagos state not found — run StateLgaSeeder first.');

            return;
        }

        $lgas = Lga::query()->where('state_id', $lagos->id)->orderBy('name')->take(6)->get();
        if ($lgas->count() < 2) {
            $this->command->error('Need at least 2 LGAs in Lagos — check StateLgaSeeder.');

            return;
        }

        $lgaIkeja = $lgas->first();
        $lgaSurulere = $lgas->skip(1)->first() ?? $lgas->first();
        $lgaIdsForCoverage = $lgas->take(3)->pluck('id')->values()->all();

        $categories = ServiceCategory::query()->active()->ordered()->take(12)->get();
        if ($categories->count() < 3) {
            $this->command->error('Need service categories — run ServiceCategorySeeder first.');

            return;
        }

        $cat = fn (int $i) => $categories[$i % $categories->count()];

        // ———5 customers ———
        $this->seedCustomer(
            phone: '+2349010000001',
            name: 'Customer Amina',
            email: 'customer.amina@demo.test',
            scenario: 'basic',
            country: $country,
            state: $lagos,
            lgaIkeja: $lgaIkeja,
            lgaSurulere: $lgaSurulere,
        );

        $this->seedCustomer(
            phone: '+2349010000002',
            name: 'Customer Chidi',
            email: 'customer.chidi@demo.test',
            scenario: 'kyc_pending',
            country: $country,
            state: $lagos,
            lgaIkeja: $lgaIkeja,
            lgaSurulere: $lgaSurulere,
        );

        $this->seedCustomer(
            phone: '+2349010000003',
            name: 'Customer Funke',
            email: 'customer.funke@demo.test',
            scenario: 'one_address',
            country: $country,
            state: $lagos,
            lgaIkeja: $lgaIkeja,
            lgaSurulere: $lgaSurulere,
        );

        $this->seedCustomer(
            phone: '+2349010000004',
            name: 'Customer Emeka',
            email: 'customer.emeka@demo.test',
            scenario: 'two_addresses',
            country: $country,
            state: $lagos,
            lgaIkeja: $lgaIkeja,
            lgaSurulere: $lgaSurulere,
        );

        $this->seedCustomer(
            phone: '+2349010000005',
            name: 'Customer Zainab',
            email: 'customer.zainab@demo.test',
            scenario: 'unverified_phone',
            country: $country,
            state: $lagos,
            lgaIkeja: $lgaIkeja,
            lgaSurulere: $lgaSurulere,
        );

        // ——— 8 artisans ———
        // 1) Approved “pro” — multiple services, stats, available
        $this->seedArtisan(
            phone: '+2349020000001',
            name: 'Artisan Tunde Pro',
            email: 'artisan.tunde@demo.test',
            scenario: 'approved_pro',
            country: $country,
            state: $lagos,
            baseLga: $lgaIkeja,
            coverageIds: array_slice($lgaIdsForCoverage, 0, 3),
            categories: $categories,
            cat: $cat,
        );

        // 2) Approved starter — one service, low stats
        $this->seedArtisan(
            phone: '+2349020000002',
            name: 'Artisan Kemi Starter',
            email: 'artisan.kemi@demo.test',
            scenario: 'approved_starter',
            country: $country,
            state: $lagos,
            baseLga: $lgaSurulere,
            coverageIds: [$lgaSurulere->id],
            categories: $categories,
            cat: $cat,
        );

        // 3) Pending review — gates complete, submitted
        $this->seedArtisan(
            phone: '+2349020000003',
            name: 'Artisan Ibrahim Pending',
            email: 'artisan.ibrahim@demo.test',
            scenario: 'pending_review',
            country: $country,
            state: $lagos,
            baseLga: $lgaIkeja,
            coverageIds: array_slice($lgaIdsForCoverage, 0, 2),
            categories: $categories,
            cat: $cat,
        );

        // 4) Incomplete — no NIN, missing readiness
        $this->seedArtisan(
            phone: '+2349020000004',
            name: 'Artisan Ngozi Incomplete',
            email: 'artisan.ngozi@demo.test',
            scenario: 'incomplete',
            country: $country,
            state: $lagos,
            baseLga: $lgaIkeja,
            coverageIds: [],
            categories: $categories,
            cat: $cat,
        );

        // 5) Rejected — can resubmit
        $this->seedArtisan(
            phone: '+2349020000005',
            name: 'Artisan Yusuf Rejected',
            email: 'artisan.yusuf@demo.test',
            scenario: 'rejected',
            country: $country,
            state: $lagos,
            baseLga: $lgaIkeja,
            coverageIds: [$lgaIkeja->id],
            categories: $categories,
            cat: $cat,
        );

        // 6) Suspended — was listed, now hidden
        $this->seedArtisan(
            phone: '+2349020000006',
            name: 'Artisan Ada Suspended',
            email: 'artisan.ada@demo.test',
            scenario: 'suspended',
            country: $country,
            state: $lagos,
            baseLga: $lgaIkeja,
            coverageIds: [$lgaIkeja->id, $lgaSurulere->id],
            categories: $categories,
            cat: $cat,
        );

        // 7) Max services (8) — edge of cap
        $this->seedArtisan(
            phone: '+2349020000007',
            name: 'Artisan Multi-Skill Max',
            email: 'artisan.multi@demo.test',
            scenario: 'max_eight_services',
            country: $country,
            state: $lagos,
            baseLga: $lgaIkeja,
            coverageIds: array_slice($lgaIdsForCoverage, 0, 5),
            categories: $categories,
            cat: $cat,
        );

        // 8) Approved but unavailable (busy)
        $this->seedArtisan(
            phone: '+2349020000008',
            name: 'Artisan Bola Busy',
            email: 'artisan.bola@demo.test',
            scenario: 'approved_busy',
            country: $country,
            state: $lagos,
            baseLga: $lgaSurulere,
            coverageIds: [$lgaSurulere->id],
            categories: $categories,
            cat: $cat,
        );

        // ——— Recurring-booking demo specialists (approved, distinct services) ———
        $this->seedArtisanForServiceSlug(
            phone: '+2349020000101',
            name: 'Babatunde Woodworks',
            email: 'artisan.babatunde@demo.test',
            serviceSlug: 'furniture-repair',
            price: 35000,
            country: $country,
            state: $lagos,
            baseLga: $lgaIkeja,
            coverageIds: array_slice($lgaIdsForCoverage, 0, 3),
        );
        $this->seedArtisanForServiceSlug(
            phone: '+2349020000102',
            name: 'Amaka Clean Co.',
            email: 'artisan.amaka@demo.test',
            serviceSlug: 'deep-cleaning',
            price: 15000,
            country: $country,
            state: $lagos,
            baseLga: $lgaSurulere,
            coverageIds: [$lgaSurulere->id, $lgaIkeja->id],
        );
        $this->seedArtisanForServiceSlug(
            phone: '+2349020000103',
            name: 'Segun PlumbFix',
            email: 'artisan.segun@demo.test',
            serviceSlug: 'leak-repair',
            price: 12000,
            country: $country,
            state: $lagos,
            baseLga: $lgaIkeja,
            coverageIds: array_slice($lgaIdsForCoverage, 0, 2),
        );
        $this->seedArtisanForServiceSlug(
            phone: '+2349020000104',
            name: 'Fatima Spark Electric',
            email: 'artisan.fatima@demo.test',
            serviceSlug: 'electrical-maintenance',
            price: 18000,
            country: $country,
            state: $lagos,
            baseLga: $lgaIkeja,
            coverageIds: array_slice($lgaIdsForCoverage, 0, 4),
        );
        $this->seedArtisanForServiceSlug(
            phone: '+2349020000105',
            name: 'Chuka Caterers',
            email: 'artisan.chuka@demo.test',
            serviceSlug: 'catering-services',
            price: 45000,
            country: $country,
            state: $lagos,
            baseLga: $lgaSurulere,
            coverageIds: [$lgaSurulere->id],
        );
        $this->seedArtisanForServiceSlug(
            phone: '+2349020000106',
            name: 'Hassan Movers',
            email: 'artisan.hassan@demo.test',
            serviceSlug: 'house-moving',
            price: 25000,
            country: $country,
            state: $lagos,
            baseLga: $lgaIkeja,
            coverageIds: array_slice($lgaIdsForCoverage, 0, 5),
        );

        $this->command->info('Demo users seeded. Login password for all: '.self::PASSWORD);
        $this->command->table(
            ['Role', 'Phone', 'Scenario'],
            [
                ['Customer', '+2349010000001', 'basic verified'],
                ['Customer', '+2349010000002', 'KYC pending NIN'],
                ['Customer', '+2349010000003', 'one default address'],
                ['Customer', '+2349010000004', 'two addresses'],
                ['Customer', '+2349010000005', 'phone not verified'],
                ['Artisan', '+2349020000001', 'approved pro, 3 services, stats'],
                ['Artisan', '+2349020000002', 'approved starter, 1 service'],
                ['Artisan', '+2349020000003', 'pending_review (ready)'],
                ['Artisan', '+2349020000004', 'incomplete (no NIN)'],
                ['Artisan', '+2349020000005', 'rejected'],
                ['Artisan', '+2349020000006', 'suspended'],
                ['Artisan', '+2349020000007', 'approved, 8 services'],
                ['Artisan', '+2349020000008', 'approved, is_available=false'],
                ['Artisan', '+2349020000101', 'Babatunde — furniture repair'],
                ['Artisan', '+2349020000102', 'Amaka — deep cleaning'],
                ['Artisan', '+2349020000103', 'Segun — plumbing'],
                ['Artisan', '+2349020000104', 'Fatima — electrical'],
                ['Artisan', '+2349020000105', 'Chuka — catering'],
                ['Artisan', '+2349020000106', 'Hassan — house moving'],
            ]
        );
    }

    private function seedArtisanForServiceSlug(
        string $phone,
        string $name,
        string $email,
        string $serviceSlug,
        float $price,
        Country $country,
        State $state,
        Lga $baseLga,
        array $coverageIds,
    ): void {
        $catalogService = Service::query()->where('slug', $serviceSlug)->first();
        if (! $catalogService) {
            $this->command->warn("Service slug {$serviceSlug} not found — skip artisan {$name}.");

            return;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'phone' => $phone,
                'name' => $name,
                'password' => self::PASSWORD,
                'user_type' => UserType::Artisan,
                'is_phone_verified' => true,
                'is_active' => true,
                'whatsapp_optin' => true,
            ]
        );

        $profile = ArtisanProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'bio' => "Specialist demo artisan for {$catalogService->name}.",
                'years_experience' => 8,
                'whatsapp_number' => $phone,
                'whatsapp_verified' => true,
                'base_state_id' => $state->id,
                'base_lga_id' => $baseLga->id,
                'coverage_lga_ids' => array_values(array_unique($coverageIds)),
                'profile_status' => 'approved',
                'approved_at' => now()->subMonth(),
                'is_available' => true,
                'average_rating' => 4.85,
                'total_jobs' => 28,
                'total_reviews' => 22,
                'tier' => 'pro',
                'preferred_catalog_service_id' => $catalogService->id,
            ]
        );

        $profile->services()->withTrashed()->forceDelete();
        ArtisanService::query()->updateOrCreate(
            [
                'artisan_profile_id' => $profile->id,
                'service_id' => $catalogService->id,
            ],
            [
                'service_category_id' => $catalogService->service_category_id,
                'price_type' => 'fixed',
                'price_amount' => $price,
                'years_experience' => 8,
                'description' => 'Primary offering: '.$catalogService->name,
                'service_rating' => 4.9,
                'service_jobs_count' => 20,
                'status' => 'active',
            ]
        );

        UserKyc::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'nin' => sprintf('223456789%02d', min(99, $user->id)),
                'nin_verified' => true,
                'nin_status' => 'verified',
                'nin_first_name' => explode(' ', $name)[0] ?? 'Demo',
                'nin_last_name' => explode(' ', $name)[1] ?? 'Specialist',
                'nin_verified_at' => now()->subDays(20),
                'kyc_status' => 'approved',
                'kyc_approved_at' => now()->subDays(20),
            ]
        );
    }

    private function seedCustomer(
        string $phone,
        string $name,
        string $email,
        string $scenario,
        Country $country,
        State $state,
        Lga $lgaIkeja,
        Lga $lgaSurulere,
    ): void {
        $verified = $scenario !== 'unverified_phone';

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'phone' => $phone,
                'name' => $name,
                'password' => self::PASSWORD,
                'user_type' => UserType::User,
                'is_phone_verified' => $verified,
                'is_active' => true,
                'whatsapp_optin' => true,
            ]
        );

        if ($scenario === 'kyc_pending') {
            UserKyc::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nin' => '12345678901',
                    'nin_verified' => false,
                    'nin_status' => 'pending',
                    'kyc_status' => 'pending',
                ]
            );
        }

        if ($scenario === 'one_address') {
            UserLocation::query()->updateOrCreate(
                ['user_id' => $user->id, 'label' => 'Home'],
                [
                    'country_id' => $country->id,
                    'state_id' => $state->id,
                    'lga_id' => $lgaIkeja->id,
                    'street_address' => '12 Demo Street, Ikeja',
                    'is_default' => true,
                ]
            );
        }

        if ($scenario === 'two_addresses') {
            UserLocation::query()->updateOrCreate(
                ['user_id' => $user->id, 'label' => 'Home'],
                [
                    'country_id' => $country->id,
                    'state_id' => $state->id,
                    'lga_id' => $lgaIkeja->id,
                    'street_address' => '1 Home Road',
                    'is_default' => false,
                ]
            );
            UserLocation::query()->updateOrCreate(
                ['user_id' => $user->id, 'label' => 'Office'],
                [
                    'country_id' => $country->id,
                    'state_id' => $state->id,
                    'lga_id' => $lgaSurulere->id,
                    'street_address' => '99 Office Close',
                    'is_default' => true,
                ]
            );
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ServiceCategory>  $categories
     * @param  callable(int): ServiceCategory  $cat
     */
    private function seedArtisan(
        string $phone,
        string $name,
        string $email,
        string $scenario,
        Country $country,
        State $state,
        Lga $baseLga,
        array $coverageIds,
        $categories,
        callable $cat,
    ): void {
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'phone' => $phone,
                'name' => $name,
                'password' => self::PASSWORD,
                'user_type' => UserType::Artisan,
                'is_phone_verified' => true,
                'is_active' => true,
                'whatsapp_optin' => true,
                'avatar' => $scenario === 'incomplete' ? null : 'https://images.unsplash.com/photo-1544502062-f82887f03d1c?fm=jpg&q=60&w=3000&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8Mnx8c2lsaG91ZXR0ZXxlbnwwfHwwfHx8MA%3D%3D',
            ]
        );

        $profileData = [
            'bio' => match ($scenario) {
                'incomplete' => null,
                default => 'Demo artisan bio for testing. Reliable and on time.',
            },
            'years_experience' => match ($scenario) {
                'approved_pro', 'max_eight_services' => 12,
                'approved_starter', 'approved_busy' => 2,
                default => 5,
            },
            'whatsapp_number' => $scenario === 'incomplete' ? null : $phone,
            'whatsapp_verified' => $scenario !== 'incomplete',
            'base_state_id' => $state->id,
            'base_lga_id' => $scenario === 'incomplete' ? null : $baseLga->id,
            'coverage_lga_ids' => ($scenario === 'incomplete' || $coverageIds === []) ? null : array_values(array_unique($coverageIds)),
            'profile_status' => 'incomplete',
            'rejection_reason' => null,
            'approved_at' => null,
            'approved_by' => null,
            'is_available' => true,
            'average_rating' => 0,
            'total_jobs' => 0,
            'total_reviews' => 0,
            'tier' => 'starter',
        ];

        if ($scenario === 'approved_pro') {
            $profileData['profile_status'] = 'approved';
            $profileData['approved_at'] = now()->subMonths(2);
            $profileData['average_rating'] = 4.75;
            $profileData['total_jobs'] = 45;
            $profileData['total_reviews'] = 38;
            $profileData['tier'] = 'pro';
        }

        if ($scenario === 'approved_starter') {
            $profileData['profile_status'] = 'approved';
            $profileData['approved_at'] = now()->subWeeks(2);
            $profileData['average_rating'] = 4.2;
            $profileData['total_jobs'] = 4;
            $profileData['total_reviews'] = 3;
            $profileData['tier'] = 'starter';
        }

        if ($scenario === 'pending_review') {
            $profileData['profile_status'] = 'pending_review';
        }

        if ($scenario === 'rejected') {
            $profileData['profile_status'] = 'rejected';
            $profileData['rejection_reason'] = 'Demo: unclear certification photo. Please re-upload.';
        }

        if ($scenario === 'suspended') {
            $profileData['profile_status'] = 'suspended';
            $profileData['approved_at'] = now()->subMonth();
            $profileData['average_rating'] = 4.5;
            $profileData['total_jobs'] = 20;
            $profileData['tier'] = 'trusted';
        }

        if ($scenario === 'max_eight_services') {
            $profileData['profile_status'] = 'approved';
            $profileData['approved_at'] = now()->subWeek();
            $profileData['average_rating'] = 4.35;
            $profileData['total_jobs'] = 18;
            $profileData['tier'] = 'trusted';
        }

        if ($scenario === 'approved_busy') {
            $profileData['profile_status'] = 'approved';
            $profileData['approved_at'] = now()->subDays(10);
            $profileData['is_available'] = false;
            $profileData['average_rating'] = 4.9;
            $profileData['total_jobs'] = 12;
            $profileData['tier'] = 'starter';
        }

        $profile = ArtisanProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            $profileData
        );

        $profile->services()->withTrashed()->forceDelete();

        $serviceCount = match ($scenario) {
            'approved_pro' => 3,
            'approved_starter' => 1,
            'pending_review' => 2,
            'incomplete' => 1,
            'rejected' => 2,
            'suspended' => 2,
            'max_eight_services' => min(5, $categories->count()),
            'approved_busy' => 2,
            default => 1,
        };

        $preferredCatalogServiceId = null;
        for ($i = 0; $i < $serviceCount; $i++) {
            $c = $cat($i);
            $catalogService = Service::query()
                ->where('service_category_id', $c->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first();
            if (! $catalogService) {
                continue;
            }
            ArtisanService::query()->updateOrCreate(
                [
                    'artisan_profile_id' => $profile->id,
                    'service_id' => $catalogService->id,
                ],
                [
                    'service_category_id' => $c->id,
                    'price_type' => $i === 0 ? 'fixed' : 'negotiable',
                    'price_amount' => 5000 + ($i * 500),
                    'years_experience' => min(15, $i + 2),
                    'description' => 'Demo offering for '.$c->name,
                    'service_rating' => match ($scenario) {
                        'approved_pro', 'approved_busy', 'max_eight_services' => round(4.2 + ($i * 0.05), 2),
                        'approved_starter', 'suspended' => 4.0,
                        default => 0,
                    },
                    'service_jobs_count' => match ($scenario) {
                        'approved_pro' => 12 + $i * 5,
                        'max_eight_services' => 3 + $i,
                        default => 0,
                    },
                    'status' => 'active',
                ]
            );
            if ($i === 0) {
                $preferredCatalogServiceId = $catalogService->id;
            }
        }

        $profile->forceFill(['preferred_catalog_service_id' => $preferredCatalogServiceId])->save();

        if ($scenario === 'incomplete') {
            UserKyc::query()->where('user_id', $user->id)->delete();
        } else {
            $nin = sprintf('123456789%02d', min(99, $user->id));
            UserKyc::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nin' => $nin,
                    'nin_verified' => true,
                    'nin_status' => 'verified',
                    'nin_first_name' => explode(' ', $name)[1] ?? 'Demo',
                    'nin_last_name' => explode(' ', $name)[2] ?? 'User',
                    'nin_verified_at' => now()->subDays(30),
                    'kyc_status' => 'approved',
                    'kyc_approved_at' => now()->subDays(30),
                ]
            );
        }

        ArtisanCertification::query()->where('artisan_profile_id', $profile->id)->delete();
        if (in_array($scenario, ['approved_pro', 'pending_review', 'max_eight_services'], true)) {
            $firstCat = $cat(0);
            ArtisanCertification::query()->updateOrCreate(
                [
                    'artisan_profile_id' => $profile->id,
                    'service_category_id' => $firstCat->id,
                    'title' => 'Demo Trade Certificate',
                ],
                [
                    'issuing_body' => 'Demo Board',
                    'issued_date' => now()->subYears(2)->toDateString(),
                    'file_url' => 'https://res.cloudinary.com/demo/raw/upload/v1/cert-demo.pdf',
                    'file_type' => 'pdf',
                    'verification_status' => 'unverified',
                    'is_visible' => true,
                ]
            );
        }
    }

    private function migrateLegacyDemoPhones(): void
    {
        foreach (self::LEGACY_PHONE_MAP as $old => $new) {
            $updated = User::query()->where('phone', $old)->update(['phone' => $new]);
            if ($updated > 0 && $this->command !== null) {
                $this->command->line("Migrated demo phone {$old} → {$new} ({$updated} user(s)).");
            }
        }
    }
}