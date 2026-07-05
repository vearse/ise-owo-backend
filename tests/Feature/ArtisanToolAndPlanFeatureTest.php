<?php

namespace Tests\Feature;

use App\Enums\ArtisanToolStatus;
use App\Enums\JobAssignmentMode;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\PlanStatus;
use App\Enums\UserType;
use App\Jobs\SendPlanReminderJob;
use App\Models\ArtisanProfile;
use App\Models\ArtisanTool;
use App\Models\Job;
use App\Models\Plan;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Tool;
use App\Models\User;
use App\Notifications\PlanReminderNotification;
use App\Notifications\ReEngagementNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ArtisanToolAndPlanFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function catalogServiceId(): int
    {
        $cat = ServiceCategory::query()->create([
            'name' => 'Cat '.uniqid(),
            'slug' => 'cat-'.uniqid(),
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $svc = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Offer',
            'slug' => 'svc-'.uniqid(),
            'description' => null,
            'icon' => null,
            'price' => 5000,
            'sort_order' => 0,
            'is_active' => true,
            'avg_hours' => null,
        ]);

        return $svc->id;
    }

    private function artisanWithService(): array
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create(['user_id' => $user->id, 'profile_status' => 'incomplete']);
        Sanctum::actingAs($user);
        $sid = $this->catalogServiceId();
        $this->postJson('/api/v1/artisan/services', [
            'service_id' => $sid,
            'packages' => [
                ['name' => 'Standard', 'price' => 5000],
            ],
        ])->assertCreated();

        $tool = Tool::query()->create([
            'name' => 'Pipe wrench',
            'slug' => 'pipe-wrench-'.uniqid(),
            'icon' => null,
            'category' => 'Plumbing',
            'is_active' => true,
        ]);
        $service = Service::query()->findOrFail($sid);
        $service->tools()->attach($tool->id, [
            'is_required' => true,
            'is_recommended' => false,
            'priority' => 0,
        ]);

        return [$user, $profile, $tool, $service];
    }

    public function test_suggestions_include_tools_from_artisan_services(): void
    {
        [$user, , $tool] = $this->artisanWithService();

        $res = $this->getJson('/api/v1/artisan/tools/suggestions')->assertOk();
        $ids = collect($res->json('data'))->pluck('id')->all();
        $this->assertContains($tool->id, $ids);
    }

    public function test_manual_artisan_tool_requires_name_only(): void
    {
        $this->artisanWithService();

        $this->postJson('/api/v1/artisan/tools', [
            'name' => 'Custom ladder',
            'status' => ArtisanToolStatus::Owned->value,
        ])->assertCreated();

        $this->assertDatabaseHas('artisan_tools', [
            'name' => 'Custom ladder',
            'tool_id' => null,
        ]);
    }

    public function test_catalog_tool_copies_name_from_tool(): void
    {
        [, , $tool] = $this->artisanWithService();

        $this->postJson('/api/v1/artisan/tools', [
            'tool_id' => $tool->id,
            'status' => ArtisanToolStatus::Planned->value,
        ])->assertCreated();

        $row = ArtisanTool::query()->where('tool_id', $tool->id)->first();
        $this->assertSame('Pipe wrench', $row->name);
    }

    public function test_bulk_suggested_rejects_tool_not_in_suggestions(): void
    {
        [, , $tool] = $this->artisanWithService();
        $other = Tool::query()->create([
            'name' => 'Other',
            'slug' => 'other-'.uniqid(),
            'icon' => null,
            'category' => 'X',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/artisan/tools/bulk-suggested', [
            'items' => [
                ['tool_id' => $other->id, 'status' => ArtisanToolStatus::Owned->value],
            ],
        ])->assertStatus(422);
    }

    public function test_plan_create_for_customer_job_and_send_due(): void
    {
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $job = Job::query()->create([
            'customer_id' => $customer->id,
            'title' => 'Leak repair',
            'publication_status' => JobPublicationStatus::Draft,
            'assignment_mode' => JobAssignmentMode::Broadcast,
            'status' => JobStatus::Pending,
        ]);

        Sanctum::actingAs($customer);

        $this->postJson('/api/v1/plans', [
            'remind_at' => now()->addMinute()->toIso8601String(),
            'remindable_type' => 'job',
            'remindable_id' => $job->id,
            'title' => 'Follow up',
        ])->assertCreated();

        $plan = Plan::query()->first();
        $this->assertNotNull($plan);
        $this->assertSame(PlanStatus::Pending, $plan->status);

        $this->travelTo(Carbon::parse($plan->remind_at)->addMinutes(5));

        Notification::fake();
        (new SendPlanReminderJob($plan->id))->handle();
        Notification::assertSentTo($customer, PlanReminderNotification::class);
        $this->assertSame(PlanStatus::Sent, $plan->fresh()->status);
    }

    public function test_plan_forbidden_for_job_not_owned(): void
    {
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $other = User::factory()->create(['user_type' => UserType::User]);
        $job = Job::query()->create([
            'customer_id' => $customer->id,
            'title' => 'Job',
            'publication_status' => JobPublicationStatus::Draft,
            'assignment_mode' => JobAssignmentMode::Broadcast,
            'status' => JobStatus::Pending,
        ]);

        Sanctum::actingAs($other);
        $this->postJson('/api/v1/plans', [
            'remind_at' => now()->addHour()->toIso8601String(),
            'remindable_type' => 'job',
            'remindable_id' => $job->id,
        ])->assertStatus(422);
    }

    public function test_plan_for_artisan_tool_manual(): void
    {
        [$user, $profile] = $this->artisanWithService();
        $toolRow = ArtisanTool::query()->create([
            'artisan_profile_id' => $profile->id,
            'tool_id' => null,
            'name' => 'Rope',
            'status' => ArtisanToolStatus::Planned,
        ]);

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/plans', [
            'remind_at' => now()->addHour()->toIso8601String(),
            'remindable_type' => 'artisan_tool',
            'remindable_id' => $toolRow->id,
        ])->assertCreated();
    }

    public function test_plan_manual_requires_title_or_body(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/plans', [
            'remind_at' => now()->addHour()->toIso8601String(),
            'remindable_type' => 'manual',
        ])->assertStatus(422);
    }

    public function test_plan_manual_persists_null_remindable_and_sends_due(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/plans', [
            'remind_at' => now()->addMinute()->toIso8601String(),
            'remindable_type' => 'manual',
            'title' => 'Buy supplies',
            'body' => 'Pick up at depot',
        ])->assertCreated();

        $plan = Plan::query()->first();
        $this->assertNotNull($plan);
        $this->assertNull($plan->remindable_type);
        $this->assertNull($plan->remindable_id);
        $this->assertSame('Buy supplies', $plan->title);
        $this->assertSame(PlanStatus::Pending, $plan->status);

        $this->travelTo(Carbon::parse($plan->remind_at)->addMinutes(5));

        Notification::fake();
        (new SendPlanReminderJob($plan->id))->handle();
        Notification::assertSentTo($user, PlanReminderNotification::class);
        $this->assertSame(PlanStatus::Sent, $plan->fresh()->status);
    }

    public function test_user_can_complete_pending_plan_without_cancelling(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/plans', [
            'remind_at' => now()->addHour()->toIso8601String(),
            'remindable_type' => 'manual',
            'title' => 'Follow up supplies',
        ])->assertCreated();

        $plan = Plan::query()->first();
        $this->assertNotNull($plan);
        $this->assertSame(PlanStatus::Pending, $plan->status);

        $this->postJson("/api/v1/plans/{$plan->id}/complete")->assertOk();

        $plan->refresh();
        $this->assertSame(PlanStatus::Sent, $plan->status);
        $this->assertNotNull($plan->sent_at);
        $this->assertNull($plan->cancelled_at);
    }

    public function test_user_cancel_plan_sets_cancelled_not_sent(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/plans', [
            'remind_at' => now()->addHour()->toIso8601String(),
            'remindable_type' => 'manual',
            'title' => 'Later',
        ])->assertCreated();

        $plan = Plan::query()->first();
        $this->deleteJson("/api/v1/plans/{$plan->id}")->assertOk();

        $plan->refresh();
        $this->assertSame(PlanStatus::Cancelled, $plan->status);
        $this->assertNotNull($plan->cancelled_at);
    }

    public function test_artisan_tools_index_includes_next_pending_plan_time(): void
    {
        [$user, $profile] = $this->artisanWithService();
        $toolRow = ArtisanTool::query()->create([
            'artisan_profile_id' => $profile->id,
            'tool_id' => null,
            'name' => 'Rope',
            'status' => ArtisanToolStatus::Planned,
        ]);

        Sanctum::actingAs($user);
        $future = now()->addDays(3)->startOfMinute()->toIso8601String();
        $this->postJson('/api/v1/plans', [
            'remind_at' => $future,
            'remindable_type' => 'artisan_tool',
            'remindable_id' => $toolRow->id,
            'title' => 'Buy rope',
        ])->assertCreated();

        $res = $this->getJson('/api/v1/artisan/tools')->assertOk();
        $row = collect($res->json('data'))->firstWhere('id', $toolRow->id);
        $this->assertNotNull($row);
        $this->assertNotEmpty($row['next_plan_remind_at']);
        $this->assertTrue(
            Carbon::parse($row['next_plan_remind_at'])->equalTo(Carbon::parse($future)),
            'next_plan_remind_at should match pending plan remind_at'
        );
    }

    public function test_reengagement_command_notifies_inactive_user(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        $user = User::factory()->create([
            'last_seen_at' => now()->subDays(2),
            'last_reengagement_notification_at' => null,
            'reengagement_milestone_sent' => null,
        ]);

        Notification::fake();
        $this->artisan('reengagement:dispatch');
        Notification::assertSentTo($user, ReEngagementNotification::class);
        $this->assertSame(1, $user->fresh()->reengagement_milestone_sent);
    }

    public function test_reengagement_skips_recently_nudged_user(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        $user = User::factory()->create([
            'last_seen_at' => now()->subDays(5),
            'last_reengagement_notification_at' => now()->subDay(),
            'reengagement_milestone_sent' => 1,
        ]);

        Notification::fake();
        $this->artisan('reengagement:dispatch');
        Notification::assertNotSentTo($user, ReEngagementNotification::class);
    }
}
