<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JobLifecyclePhase;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use App\Services\Jobs\JobLifecycle;
use App\Services\Jobs\JobStatusTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminSystemsLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_operational_scope_filters_drafts(): void
    {
        $customer = User::factory()->create();

        Job::query()->create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'customer_id' => $customer->id,
            'title' => 'Draft',
            'publication_status' => JobPublicationStatus::Draft,
            'status' => JobStatus::Pending,
        ]);

        Job::query()->create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'customer_id' => $customer->id,
            'title' => 'Published',
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Pending,
        ]);

        $this->assertSame(1, Job::query()->operational()->count());
    }

    public function test_lifecycle_phase_draft_and_queued(): void
    {
        $customer = User::factory()->create();

        $draft = new Job([
            'publication_status' => JobPublicationStatus::Draft,
            'status' => JobStatus::Pending,
            'artisan_id' => null,
        ]);
        $this->assertSame(JobLifecyclePhase::Draft, JobLifecycle::lifecyclePhase($draft));

        $queued = new Job([
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Dispatching,
            'artisan_id' => null,
        ]);
        $this->assertSame(JobLifecyclePhase::Queued, JobLifecycle::lifecyclePhase($queued));
    }

    public function test_marketplace_transition_matrix_rejects_dispatching_to_completed(): void
    {
        $svc = new JobStatusTransitionService;
        $this->assertFalse($svc->canTransition(JobStatus::Dispatching, JobStatus::Completed));
        $this->assertTrue($svc->canTransition(JobStatus::Dispatching, JobStatus::Accepted));
    }

    public function test_admin_matrix_allows_dispute_restore(): void
    {
        $svc = new JobStatusTransitionService;
        $this->assertTrue($svc->canTransition(JobStatus::Disputed, JobStatus::InProgress, true));
    }
}
