<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\JobMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class JobMediaDirectUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        /** @var array<string, mixed> $fresh */
        $fresh = require config_path('cloudinary_uploads.php');
        config(['cloudinary_uploads' => $fresh]);
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_confirm_job_media_creates_job_media_and_links_media_row(): void
    {
        config(['services.cloudinary.cloud' => 'testcloud']);

        $prefix = config('cloudinary_uploads.contexts.job_media.public_id_prefix');
        $this->assertIsString($prefix);
        $this->assertNotSame('', $prefix);

        $customer = User::factory()->create();
        $job = Job::query()->create([
            'customer_id' => $customer->id,
            'title' => 'Draft booking',
            'publication_status' => JobPublicationStatus::Draft,
            'status' => JobStatus::Pending,
        ]);

        Sanctum::actingAs($customer);

        $publicId = $prefix.'/upload-key-unit-test';
        $secureUrl = 'https://res.cloudinary.com/testcloud/image/upload/v1/'.$publicId.'.jpg';

        $response = $this->postJson('/api/v1/uploads/confirm', [
            'context' => 'job_media',
            'job_uuid' => $job->uuid,
            'public_id' => $publicId,
            'secure_url' => $secureUrl,
            'bytes' => 1000,
            'resource_type' => 'image',
            'format' => 'jpg',
        ], [
            'Idempotency-Key' => 'job-media-test-'.uniqid('', true),
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.job_media.url', $secureUrl);
        $this->assertIsInt($response->json('data.job_media.id'));

        $this->assertDatabaseCount('job_media', 1);
        $jm = JobMedia::query()->first();
        $this->assertNotNull($jm);
        $this->assertSame($secureUrl, $jm->path);
        $this->assertSame('cloudinary', $jm->disk);

        $this->assertDatabaseHas('media', [
            'context' => 'job_media',
            'subject_type' => JobMedia::class,
            'subject_id' => $jm->id,
        ]);
    }
}
