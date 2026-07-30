<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CancellationParty;
use App\Enums\CancellationReasonCode;
use App\Enums\JobAssignmentMode;
use App\Enums\JobDispatchStatus;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Models\Country;
use App\Models\Job;
use App\Models\JobCancellation;
use App\Models\JobDispatch;
use App\Models\Lga;
use App\Models\Service;
use App\Models\State;
use App\Models\User;
use Database\Seeders\Concerns\GuardsAgainstProductionDemoSeed;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo operational jobs for local / QA admin and dispatch testing.
 *
 * Tied to accounts from DemoUsersSeeder (demo.test emails). Idempotent via fixed UUIDs.
 *
 * Run:
 *   php artisan db:seed
 *   php artisan db:seed --class=DemoUsersSeeder
 *   php artisan db:seed --class=DemoJobsSeeder
 *
 * Not registered in DatabaseSeeder. Blocked in production unless ALLOW_DEMO_SEEDERS=true.
 */
final class DemoJobsSeeder extends Seeder
{
    use GuardsAgainstProductionDemoSeed;

    /** @var array<string, string> */
    private const JOB_UUIDS = [
        'dispatch_unassigned' => 'd1000001-0000-4000-8000-000000000001',
        'dispatch_pending' => 'd1000002-0000-4000-8000-000000000002',
        'active_in_progress' => 'd1000003-0000-4000-8000-000000000003',
        'completed' => 'd1000004-0000-4000-8000-000000000004',
        'cancelled' => 'd1000005-0000-4000-8000-000000000005',
        'created_today' => 'd1000006-0000-4000-8000-000000000006',
        'draft' => 'd1000007-0000-4000-8000-000000000007',
        'dispatch_with_offer' => 'd1000008-0000-4000-8000-000000000008',
    ];

    public function run(): void
    {
        if ($this->abortIfProductionDemoSeedDisabled()) {
            return;
        }

        $country = Country::query()->where('code', 'NG')->first();
        if (! $country) {
            $this->command?->error('Run CountrySeeder first.');

            return;
        }

        $lagos = State::query()->where('country_id', $country->id)->where('name', 'Lagos')->first();
        if (! $lagos) {
            $this->command?->error('Lagos state not found — run StateLgaSeeder first.');

            return;
        }

        $lga = Lga::query()->where('state_id', $lagos->id)->orderBy('name')->first();
        if (! $lga) {
            $this->command?->error('Need at least one LGA in Lagos.');

            return;
        }

        $customerAmina = User::query()->where('email', 'customer.amina@demo.test')->first();
        $customerChidi = User::query()->where('email', 'customer.chidi@demo.test')->first();
        $customerFunke = User::query()->where('email', 'customer.funke@demo.test')->first();
        $customerEmeka = User::query()->where('email', 'customer.emeka@demo.test')->first();
        $artisanTunde = User::query()->where('email', 'artisan.tunde@demo.test')->first();
        $artisanKemi = User::query()->where('email', 'artisan.kemi@demo.test')->first();

        if (! $customerAmina || ! $customerChidi || ! $customerFunke || ! $customerEmeka) {
            $this->command?->error('Run DemoUsersSeeder first (demo customers missing).');

            return;
        }

        if (! $artisanTunde || ! $artisanKemi) {
            $this->command?->error('Run DemoUsersSeeder first (demo artisans missing).');

            return;
        }

        $leakRepair = Service::query()->where('slug', 'leak-repair')->first();
        $deepClean = Service::query()->where('slug', 'deep-cleaning')->first();
        $furnitureRepair = Service::query()->where('slug', 'furniture-repair')->first();

        if (! $leakRepair || ! $deepClean) {
            $this->command?->error('Need catalog services (leak-repair, deep-cleaning) — run ServicePackageSeeder first.');

            return;
        }

        $serviceForFurniture = $furnitureRepair ?? $leakRepair;

        $baseLocation = [
            'country_id' => $country->id,
            'state_id' => $lagos->id,
            'lga_id' => $lga->id,
            'area' => 'Demo estate',
            'street_address' => '12 Demo Street, Lagos',
        ];

        $this->upsertJob(self::JOB_UUIDS['dispatch_unassigned'], array_merge($baseLocation, [
            'customer_id' => $customerAmina->id,
            'service_category_id' => $leakRepair->service_category_id,
            'service_id' => $leakRepair->id,
            'title' => '[Demo] Kitchen leak — dispatch queue',
            'description' => 'Demo job for admin dispatch desk. Unassigned, awaiting artisan offers.',
            'publication_status' => JobPublicationStatus::Published,
            'assignment_mode' => JobAssignmentMode::Broadcast,
            'status' => JobStatus::Dispatching,
            'offered_price' => 12000,
            'agreed_price' => null,
            'artisan_id' => null,
            'scheduled_at' => now()->addDay()->setTime(10, 0),
            'duration_hours' => 2,
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subHours(3),
        ]));

        $this->upsertJob(self::JOB_UUIDS['dispatch_pending'], array_merge($baseLocation, [
            'customer_id' => $customerChidi->id,
            'service_category_id' => $deepClean->service_category_id,
            'service_id' => $deepClean->id,
            'title' => '[Demo] Deep clean — pending pickup',
            'description' => 'Demo pending job for dispatch and jobs list filters.',
            'publication_status' => JobPublicationStatus::Published,
            'assignment_mode' => JobAssignmentMode::Broadcast,
            'status' => JobStatus::Pending,
            'offered_price' => 15000,
            'artisan_id' => null,
            'scheduled_at' => now()->addDays(2)->setTime(9, 0),
            'duration_hours' => 4,
            'created_at' => now()->subDay(),
            'updated_at' => now()->subHours(6),
        ]));

        $this->upsertJob(self::JOB_UUIDS['active_in_progress'], array_merge($baseLocation, [
            'customer_id' => $customerFunke->id,
            'service_category_id' => $serviceForFurniture->service_category_id,
            'service_id' => $serviceForFurniture->id,
            'artisan_id' => $artisanTunde->id,
            'title' => '[Demo] Furniture repair — in progress',
            'description' => 'Demo active job assigned to Artisan Tunde Pro.',
            'publication_status' => JobPublicationStatus::Published,
            'assignment_mode' => JobAssignmentMode::Broadcast,
            'status' => JobStatus::InProgress,
            'offered_price' => 35000,
            'agreed_price' => 35000,
            'scheduled_at' => now()->subHours(2),
            'duration_hours' => 3,
            'created_at' => now()->subDays(5),
            'updated_at' => now()->subHour(),
        ]));

        $completedAt = now()->subDays(3)->setTime(16, 30);
        $this->upsertJob(self::JOB_UUIDS['completed'], array_merge($baseLocation, [
            'customer_id' => $customerEmeka->id,
            'service_category_id' => $deepClean->service_category_id,
            'service_id' => $deepClean->id,
            'artisan_id' => $artisanTunde->id,
            'title' => '[Demo] Completed deep clean',
            'description' => 'Demo completed job for reports and history.',
            'publication_status' => JobPublicationStatus::Published,
            'assignment_mode' => JobAssignmentMode::Broadcast,
            'status' => JobStatus::Completed,
            'offered_price' => 15000,
            'agreed_price' => 15000,
            'scheduled_at' => $completedAt->copy()->subHours(4),
            'duration_hours' => 4,
            'completed_at' => $completedAt,
            'created_at' => now()->subDays(7),
            'updated_at' => $completedAt,
        ]));

        $cancelledJob = $this->upsertJob(self::JOB_UUIDS['cancelled'], array_merge($baseLocation, [
            'customer_id' => $customerAmina->id,
            'service_category_id' => $leakRepair->service_category_id,
            'service_id' => $leakRepair->id,
            'title' => '[Demo] Cancelled leak repair',
            'description' => 'Demo cancelled job.',
            'publication_status' => JobPublicationStatus::Published,
            'assignment_mode' => JobAssignmentMode::Broadcast,
            'status' => JobStatus::Cancelled,
            'offered_price' => 12000,
            'artisan_id' => null,
            'cancelled_at' => now()->subDays(1),
            'cancellation_party' => CancellationParty::Customer,
            'cancellation_reason_code' => CancellationReasonCode::ChangedMind,
            'cancellation_reason' => 'Customer changed plans',
            'created_at' => now()->subDays(4),
            'updated_at' => now()->subDays(1),
        ]));
        JobCancellation::query()->updateOrCreate(
            ['job_id' => $cancelledJob->id],
            [
                'cancellation_reason' => 'Customer changed plans',
                'cancellation_reason_code' => CancellationReasonCode::ChangedMind,
                'cancellation_party' => CancellationParty::Customer,
                'cancelled_at' => $cancelledJob->cancelled_at ?? now()->subDays(1),
                'cancelled_by' => $customerAmina->id,
            ],
        );

        $today = Carbon::today()->setTime(14, 0);
        $this->upsertJob(self::JOB_UUIDS['created_today'], array_merge($baseLocation, [
            'customer_id' => $customerChidi->id,
            'service_category_id' => $leakRepair->service_category_id,
            'service_id' => $leakRepair->id,
            'title' => '[Demo] Posted today — dashboard',
            'description' => 'Demo job created today for dashboard and daily review counts.',
            'publication_status' => JobPublicationStatus::Published,
            'assignment_mode' => JobAssignmentMode::Broadcast,
            'status' => JobStatus::Dispatching,
            'offered_price' => 12000,
            'artisan_id' => null,
            'scheduled_at' => $today->copy()->addDay(),
            'duration_hours' => 2,
            'created_at' => $today,
            'updated_at' => $today,
        ]));

        $this->upsertJob(self::JOB_UUIDS['draft'], array_merge($baseLocation, [
            'customer_id' => $customerFunke->id,
            'service_category_id' => $deepClean->service_category_id,
            'service_id' => $deepClean->id,
            'title' => '[Demo] Draft booking',
            'description' => 'Demo draft — not published yet.',
            'publication_status' => JobPublicationStatus::Draft,
            'assignment_mode' => JobAssignmentMode::Broadcast,
            'status' => JobStatus::Pending,
            'offered_price' => 15000,
            'artisan_id' => null,
            'created_at' => now()->subHours(5),
            'updated_at' => now()->subHours(5),
        ]));

        $offerJob = $this->upsertJob(self::JOB_UUIDS['dispatch_with_offer'], array_merge($baseLocation, [
            'customer_id' => $customerEmeka->id,
            'service_category_id' => $deepClean->service_category_id,
            'service_id' => $deepClean->id,
            'title' => '[Demo] Offer sent to Kemi',
            'description' => 'Demo dispatching job with an open offer to Artisan Kemi.',
            'publication_status' => JobPublicationStatus::Published,
            'assignment_mode' => JobAssignmentMode::Broadcast,
            'status' => JobStatus::Dispatching,
            'offered_price' => 15000,
            'artisan_id' => null,
            'scheduled_at' => now()->addDays(3)->setTime(11, 0),
            'duration_hours' => 3,
            'created_at' => now()->subHours(8),
            'updated_at' => now()->subHour(),
        ]));

        JobDispatch::query()->updateOrCreate(
            [
                'job_id' => $offerJob->id,
                'artisan_id' => $artisanKemi->id,
            ],
            [
                'status' => JobDispatchStatus::Sent,
                'sent_at' => now()->subHour(),
                'expires_at' => now()->addHours(5),
            ],
        );

        $this->command?->info('Demo jobs seeded (8 scenarios). Use admin dispatch desk and jobs list to review.');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function upsertJob(string $uuid, array $attributes): Job
    {
        /** @var Job $job */
        $job = Job::query()->updateOrCreate(
            ['uuid' => $uuid],
            $attributes,
        );

        return $job;
    }
}
