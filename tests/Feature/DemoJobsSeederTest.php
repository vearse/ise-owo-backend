<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Models\Job;
use Database\Seeders\CountrySeeder;
use Database\Seeders\DemoJobsSeeder;
use Database\Seeders\DemoUsersSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ServiceCategorySeeder;
use Database\Seeders\ServicePackageSeeder;
use Database\Seeders\StateLgaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class DemoJobsSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class,
            CountrySeeder::class,
            StateLgaSeeder::class,
            ServiceCategorySeeder::class,
            ServicePackageSeeder::class,
        ]);
        $this->seed(DemoUsersSeeder::class);
    }

    #[Test]
    public function demo_jobs_seeder_creates_idempotent_operational_jobs(): void
    {
        $this->seed(DemoJobsSeeder::class);
        $this->seed(DemoJobsSeeder::class);

        $this->assertSame(8, Job::query()->where('title', 'like', '[Demo]%')->count());
        $this->assertTrue(
            Job::query()
                ->where('uuid', 'd1000001-0000-4000-8000-000000000001')
                ->where('publication_status', JobPublicationStatus::Published)
                ->where('status', JobStatus::Dispatching)
                ->whereNull('artisan_id')
                ->exists()
        );
        $this->assertTrue(
            Job::query()
                ->where('uuid', 'd1000007-0000-4000-8000-000000000007')
                ->where('publication_status', JobPublicationStatus::Draft)
                ->exists()
        );
    }

    #[Test]
    public function demo_jobs_seeder_is_blocked_in_production_by_default(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $seeder = $this->app->make(DemoJobsSeeder::class);
        $seeder->setContainer($this->app);
        $seeder->run();

        $this->assertSame(0, Job::query()->where('title', 'like', '[Demo]%')->count());
    }
}
