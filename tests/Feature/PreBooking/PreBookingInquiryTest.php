<?php

declare(strict_types=1);

namespace Tests\Feature\PreBooking;

use App\Enums\ConversationType;
use App\Enums\PreBookingInquiryStatus;
use App\Enums\UserType;
use App\Models\AppSetting;
use App\Models\ArtisanProfile;
use App\Models\Conversation;
use App\Models\Job;
use App\Models\PreBookingInquiry;
use App\Models\PreBookingMessageFlag;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\Chat\ContactInfoFilter;
use App\Services\PreBooking\PreBookingInquiryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PreBookingInquiryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        config(['pre_booking_chat.enabled' => true]);
    }

    public function test_customer_list_returns_items_as_plain_array(): void
    {
        [$customer, $artisan, $service] = $this->seedParticipants();

        Sanctum::actingAs($customer);

        $this->postJson('/api/v1/pre-booking-inquiries', [
            'artisan_id' => $artisan->id,
            'service_id' => $service->id,
        ])->assertCreated();

        $response = $this->getJson('/api/v1/pre-booking-inquiries')->assertOk();

        $items = $response->json('data.items');
        $this->assertIsArray($items);
        $this->assertCount(1, $items);
        $this->assertSame('active', $items[0]['status'] ?? null);
        $this->assertArrayNotHasKey('data', $items);
    }

    public function test_artisan_browsing_as_customer_lists_customer_perspective_inquiries(): void
    {
        [$customer, $artisan, $service] = $this->seedParticipants();

        Sanctum::actingAs($customer);
        $this->postJson('/api/v1/pre-booking-inquiries', [
            'artisan_id' => $artisan->id,
            'service_id' => $service->id,
        ])->assertCreated();

        UserSetting::mergePreferences((int) $artisan->id, ['browse_as_customer' => true]);
        Sanctum::actingAs($artisan);

        $this->getJson('/api/v1/pre-booking-inquiries')
            ->assertOk()
            ->assertJsonCount(0, 'data.items');

        UserSetting::mergePreferences((int) $artisan->id, ['browse_as_customer' => false]);
        Sanctum::actingAs($artisan);

        $this->getJson('/api/v1/pre-booking-inquiries')
            ->assertOk()
            ->assertJsonCount(1, 'data.items');
    }

    public function test_dual_role_user_sees_customer_inquiries_only_in_customer_workspace(): void
    {
        [, $artisanB, $service] = $this->seedParticipants();

        $artisanA = User::factory()->create([
            'user_type' => UserType::Artisan,
            'username' => 'artisan_a_'.uniqid(),
        ]);
        ArtisanProfile::query()->create([
            'user_id' => $artisanA->id,
            'profile_status' => 'approved',
            'is_available' => true,
        ]);

        Sanctum::actingAs($artisanA);
        UserSetting::mergePreferences((int) $artisanA->id, ['browse_as_customer' => true]);

        $this->postJson('/api/v1/pre-booking-inquiries', [
            'artisan_id' => $artisanB->id,
            'service_id' => $service->id,
        ])->assertCreated();

        $this->getJson('/api/v1/pre-booking-inquiries')
            ->assertOk()
            ->assertJsonCount(1, 'data.items');

        UserSetting::mergePreferences((int) $artisanA->id, ['browse_as_customer' => false]);

        $this->getJson('/api/v1/pre-booking-inquiries')
            ->assertOk()
            ->assertJsonCount(0, 'data.items');
    }

    public function test_start_or_resume_reuses_open_inquiry_for_same_service(): void
    {
        [$customer, $artisan, $service] = $this->seedParticipants();

        Sanctum::actingAs($customer);

        $first = $this->postJson('/api/v1/pre-booking-inquiries', [
            'artisan_id' => $artisan->id,
            'service_id' => $service->id,
        ])->assertCreated();

        $uuid = $first->json('data.uuid');

        $second = $this->postJson('/api/v1/pre-booking-inquiries', [
            'artisan_id' => $artisan->id,
            'service_id' => $service->id,
        ])->assertCreated();

        $this->assertSame($uuid, $second->json('data.uuid'));
        $this->assertSame(1, PreBookingInquiry::query()->count());
        $this->assertDatabaseHas('conversations', [
            'pre_booking_inquiry_id' => PreBookingInquiry::query()->first()->id,
            'type' => ConversationType::PreBooking->value,
            'job_id' => null,
        ]);
    }

    public function test_customer_capped_at_three_exchanges(): void
    {
        [$customer, $artisan, $service] = $this->seedParticipants();
        Sanctum::actingAs($customer);

        $uuid = $this->postJson('/api/v1/pre-booking-inquiries', [
            'artisan_id' => $artisan->id,
            'service_id' => $service->id,
        ])->json('data.uuid');

        foreach (['Q1', 'Q2', 'Q3'] as $body) {
            $this->postJson("/api/v1/pre-booking-inquiries/{$uuid}/messages", ['body' => $body])
                ->assertCreated();
        }

        $this->postJson("/api/v1/pre-booking-inquiries/{$uuid}/messages", ['body' => 'Q4'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'book_required');

        $this->assertSame(
            PreBookingInquiryStatus::Exhausted,
            PreBookingInquiry::query()->where('uuid', $uuid)->firstOrFail()->status,
        );
    }

    public function test_contact_filter_blocks_nigerian_numbers_and_logs_flag(): void
    {
        [$customer, $artisan, $service] = $this->seedParticipants();
        Sanctum::actingAs($customer);

        $uuid = $this->postJson('/api/v1/pre-booking-inquiries', [
            'artisan_id' => $artisan->id,
            'service_id' => $service->id,
        ])->json('data.uuid');

        $this->postJson("/api/v1/pre-booking-inquiries/{$uuid}/messages", [
            'body' => 'Call me on 08031234567 please',
        ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'contact_blocked');

        $this->postJson("/api/v1/pre-booking-inquiries/{$uuid}/messages", [
            'body' => 'WhatsApp +2348031234567',
        ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'contact_blocked');

        $this->assertSame(2, PreBookingMessageFlag::query()->count());
        $this->assertSame(0, (int) PreBookingInquiry::query()->where('uuid', $uuid)->value('customer_exchange_count'));
    }

    public function test_contact_info_filter_unit_cases(): void
    {
        $filter = app(ContactInfoFilter::class);

        $this->assertNotEmpty($filter->blockedReasons('08031234567'));
        $this->assertNotEmpty($filter->blockedReasons('+2348031234567'));
        $this->assertNotEmpty($filter->blockedReasons('email me at person@example.com'));
        $this->assertNotEmpty($filter->blockedReasons('hit me on whatsapp'));
        $this->assertSame([], $filter->blockedReasons('Do you bring your own tools?'));
    }

    public function test_expire_stale_command(): void
    {
        [$customer, $artisan, $service] = $this->seedParticipants();

        $inquiry = app(PreBookingInquiryService::class)->startOrResume($customer, [
            'artisan_id' => $artisan->id,
            'service_id' => $service->id,
        ]);

        $inquiry->update(['expires_at' => now()->subHour()]);

        Artisan::call('pre-booking:expire-stale');

        $this->assertSame(
            PreBookingInquiryStatus::Expired->value,
            $inquiry->fresh()->status->value,
        );
    }

    public function test_convert_links_job_and_closes_inquiry(): void
    {
        [$customer, $artisan, $service] = $this->seedParticipants();

        $inquiry = app(PreBookingInquiryService::class)->startOrResume($customer, [
            'artisan_id' => $artisan->id,
            'service_id' => $service->id,
        ]);

        $job = Job::query()->create([
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'target_artisan_id' => $artisan->id,
            'service_category_id' => $service->service_category_id,
            'service_id' => $service->id,
            'title' => 'Test job',
            'status' => 'accepted',
            'publication_status' => 'published',
        ]);

        app(PreBookingInquiryService::class)->convertToJob($inquiry, $job);

        $inquiry->refresh();
        $this->assertSame(PreBookingInquiryStatus::Converted, $inquiry->status);
        $this->assertSame($job->id, $inquiry->converted_job_id);

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/pre-booking-inquiries/{$inquiry->uuid}/convert", [
            'job_uuid' => $job->uuid,
        ])->assertOk();
    }

    public function test_participant_can_close_active_inquiry(): void
    {
        [$customer, $artisan, $service] = $this->seedParticipants();

        Sanctum::actingAs($customer);

        $uuid = $this->postJson('/api/v1/pre-booking-inquiries', [
            'artisan_id' => $artisan->id,
            'service_id' => $service->id,
        ])->json('data.uuid');

        $this->postJson("/api/v1/pre-booking-inquiries/{$uuid}/close")
            ->assertOk()
            ->assertJsonPath('data.status', PreBookingInquiryStatus::Closed->value);

        $inquiry = PreBookingInquiry::query()->where('uuid', $uuid)->firstOrFail();
        $this->assertSame(PreBookingInquiryStatus::Closed, $inquiry->status);

        $conversation = Conversation::query()->find($inquiry->conversation_id);
        $this->assertNotNull($conversation);
        $this->assertSame('closed', $conversation->status->value ?? (string) $conversation->status);
    }

    public function test_app_setting_overrides_pre_booking_inactivity_hours(): void
    {
        AppSetting::query()->updateOrCreate(
            ['key' => AppSetting::KEY_PRE_BOOKING_INACTIVITY_HOURS],
            ['value' => '24'],
        );

        [$customer, $artisan, $service] = $this->seedParticipants();

        $inquiry = app(PreBookingInquiryService::class)->startOrResume($customer, [
            'artisan_id' => $artisan->id,
            'service_id' => $service->id,
        ]);

        $this->assertTrue($inquiry->expires_at->lte(now()->addHours(25)));
        $this->assertTrue($inquiry->expires_at->gte(now()->addHours(23)));
    }

    public function test_artisans_default_sort_last_seen(): void
    {
        $viewer = User::factory()->create(['user_type' => UserType::User]);

        $older = User::factory()->create([
            'user_type' => UserType::Artisan,
            'last_seen_at' => now()->subDays(3),
        ]);
        $newer = User::factory()->create([
            'user_type' => UserType::Artisan,
            'last_seen_at' => now()->subHour(),
        ]);

        ArtisanProfile::query()->create([
            'user_id' => $older->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'average_rating' => 5,
            'total_jobs' => 10,
        ]);
        ArtisanProfile::query()->create([
            'user_id' => $newer->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'average_rating' => 3,
            'total_jobs' => 1,
        ]);

        Sanctum::actingAs($viewer);

        $response = $this->getJson('/api/v1/artisans')->assertOk();
        $ids = collect($response->json('data.data') ?? $response->json('data'))
            ->pluck('user_id')
            ->filter()
            ->values();

        if ($ids->isEmpty()) {
            $ids = collect($response->json('data.data') ?? $response->json('data'))
                ->map(fn ($row) => $row['user']['id'] ?? $row['user_id'] ?? null)
                ->filter()
                ->values();
        }

        $this->assertSame([(int) $newer->id, (int) $older->id], $ids->take(2)->all());
    }

    /**
     * @return array{0: User, 1: User, 2: Service}
     */
    private function seedParticipants(): array
    {
        $cat = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumbing-prebook-'.uniqid(),
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Pipe fix',
            'slug' => 'pipe-fix-'.uniqid(),
            'price' => 5000,
            'avg_hours' => 1,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = User::factory()->create([
            'user_type' => UserType::Artisan,
            'username' => 'artisan_'.uniqid(),
        ]);

        ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'is_available' => true,
        ]);

        return [$customer, $artisan, $service];
    }
}
