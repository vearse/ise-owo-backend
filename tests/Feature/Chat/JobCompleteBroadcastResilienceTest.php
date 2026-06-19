<?php

declare(strict_types=1);

namespace Tests\Feature\Chat;

use App\Enums\JobStatus;
use App\Models\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\Support\SeedsChatConversation;
use Tests\TestCase;

class JobCompleteBroadcastResilienceTest extends TestCase
{
    use RefreshDatabase;
    use SeedsChatConversation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function useUnreachablePusherBroadcaster(): void
    {
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret',
            'broadcasting.connections.pusher.app_id' => 'test-app',
            'broadcasting.connections.pusher.options.cluster' => 'mt1',
            'broadcasting.connections.pusher.options.host' => '127.0.0.1',
            'broadcasting.connections.pusher.options.port' => 59999,
            'broadcasting.connections.pusher.options.scheme' => 'http',
            'broadcasting.connections.pusher.options.useTLS' => false,
        ]);
    }

    public function test_artisan_job_complete_succeeds_when_soketi_unreachable(): void
    {
        $this->useUnreachablePusherBroadcaster();

        $data = $this->seedAcceptedJobWithConversation();
        $uuid = $data['job']->uuid;

        Sanctum::actingAs($data['artisan']);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/start")->assertOk();
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/arrived")->assertOk();

        Sanctum::actingAs($data['customer']);
        $this->postJson("/api/v1/jobs/{$uuid}/acknowledge-work-started")->assertOk();

        Sanctum::actingAs($data['artisan']);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->assertSame(JobStatus::Completed, $job->status);
    }
}
