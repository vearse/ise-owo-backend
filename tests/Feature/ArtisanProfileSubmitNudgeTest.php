<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\Country;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use App\Notifications\ArtisanProfileSubmitNudgeNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ArtisanProfileSubmitNudgeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{user: User, profile: ArtisanProfile, service: Service}
     */
    private function createArtisanWithServiceOnly(): array
    {
        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true,
        ]);
        Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);

        $user = User::factory()->create([
            'user_type' => UserType::Artisan,
            'is_active' => true,
        ]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $user->id,
            'profile_status' => 'incomplete',
        ]);

        $cat = ServiceCategory::query()->create([
            'name' => 'Plumbing '.uniqid(),
            'slug' => 'plumbing-'.uniqid(),
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Pipe fix',
            'slug' => 'pipe-fix-'.uniqid(),
            'description' => 'Test',
            'icon' => null,
            'price' => 5000,
            'sort_order' => 1,
            'is_active' => true,
            'avg_hours' => 2,
        ]);

        $profile->services()->create([
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'status' => 'active',
            'price_amount' => 5000,
        ]);

        return ['user' => $user, 'profile' => $profile->fresh(), 'service' => $service, 'category' => $cat];
    }

    #[Test]
    public function test_artisan_above_twenty_percent_receives_first_daily_nudge(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        ['user' => $user, 'profile' => $profile] = $this->createArtisanWithServiceOnly();
        $user->forceFill([
            'avatar' => 'https://example.com/a.jpg',
            'email_verified_at' => now(),
        ])->save();

        Notification::fake();
        $this->artisan('artisan-profile-nudge:dispatch');

        Notification::assertSentTo($user, ArtisanProfileSubmitNudgeNotification::class, function (ArtisanProfileSubmitNudgeNotification $n): bool {
            return $n->sendCount === 1
                && $n->completion === 45
                && str_contains($n->body, '45%');
        });

        $fresh = $profile->fresh();
        $this->assertSame(1, $fresh->profile_submit_nudge_count);
        $this->assertNotNull($fresh->last_profile_submit_nudge_at);
    }

    #[Test]
    public function test_artisan_at_twenty_percent_exactly_is_not_nudged(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        ['user' => $user] = $this->createArtisanWithServiceOnly();

        Notification::fake();
        $this->artisan('artisan-profile-nudge:dispatch');

        Notification::assertNothingSentTo($user);
    }

    #[Test]
    public function test_second_nudge_requires_daily_interval(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        ['user' => $user, 'profile' => $profile] = $this->createArtisanWithServiceOnly();
        $user->forceFill([
            'avatar' => 'https://example.com/a.jpg',
            'email_verified_at' => now(),
        ])->save();

        Notification::fake();
        $this->artisan('artisan-profile-nudge:dispatch');
        Notification::assertSentToTimes($user, ArtisanProfileSubmitNudgeNotification::class, 1);

        Carbon::setTestNow('2026-07-10 18:00:00');
        $this->artisan('artisan-profile-nudge:dispatch');
        Notification::assertSentToTimes($user, ArtisanProfileSubmitNudgeNotification::class, 1);

        Carbon::setTestNow('2026-07-11 12:00:00');
        $this->artisan('artisan-profile-nudge:dispatch');
        Notification::assertSentToTimes($user, ArtisanProfileSubmitNudgeNotification::class, 2);
        $this->assertSame(2, $profile->fresh()->profile_submit_nudge_count);
    }

    #[Test]
    public function test_stops_after_three_nudges(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        ['user' => $user, 'profile' => $profile] = $this->createArtisanWithServiceOnly();
        $user->forceFill([
            'avatar' => 'https://example.com/a.jpg',
            'email_verified_at' => now(),
        ])->save();

        Notification::fake();

        for ($day = 0; $day < 5; $day++) {
            Carbon::setTestNow('2026-07-'.(10 + $day).' 12:00:00');
            $this->artisan('artisan-profile-nudge:dispatch');
        }

        Notification::assertSentToTimes($user, ArtisanProfileSubmitNudgeNotification::class, 3);
        $this->assertSame(3, $profile->fresh()->profile_submit_nudge_count);

        Carbon::setTestNow('2026-07-16 12:00:00');
        $this->artisan('artisan-profile-nudge:dispatch');
        Notification::assertSentToTimes($user, ArtisanProfileSubmitNudgeNotification::class, 3);
    }

    #[Test]
    public function test_submitted_profile_is_not_nudged(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        ['user' => $user, 'profile' => $profile] = $this->createArtisanWithServiceOnly();
        $user->forceFill([
            'avatar' => 'https://example.com/a.jpg',
            'email_verified_at' => now(),
        ])->save();
        $profile->forceFill([
            'verification_submitted_at' => now(),
            'profile_status' => 'pending_review',
        ])->save();

        Notification::fake();
        $this->artisan('artisan-profile-nudge:dispatch');

        Notification::assertNothingSentTo($user);
    }
}
