<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ArtisanServiceHiddenFromCustomersApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    /**
     * @return array{lga: Lga, cat: ServiceCategory, service: Service}
     */
    private function seedCatalog(): array
    {
        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true,
        ]);
        $lga = Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);

        $cat = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumbing-hidden-api',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Leak fix',
            'slug' => 'leak-fix-hidden',
            'price' => 5000,
            'avg_hours' => 1,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return compact('lga', 'cat', 'service');
    }

    #[Test]
    public function public_portfolio_excludes_services_hidden_from_customers(): void
    {
        $x = $this->seedCatalog();
        $owner = User::factory()->create(['user_type' => UserType::Artisan]);
        $viewer = User::factory()->create(['user_type' => UserType::User]);

        $profile = ArtisanProfile::query()->create([
            'user_id' => $owner->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $x['lga']->id,
            'base_state_id' => $x['lga']->state_id,
        ]);

        ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $x['service']->id,
            'service_category_id' => $x['cat']->id,
            'status' => 'active',
            'is_hidden_from_customers' => true,
        ]);

        Sanctum::actingAs($viewer);

        $res = $this->getJson("/api/v1/artisans/{$profile->id}")->assertOk();
        $services = $res->json('data.portfolio.services') ?? [];
        $this->assertCount(0, $services);
    }
}
