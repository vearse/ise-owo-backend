<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\ArtisanPortfolioPhoto;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\JobReview;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class GuestArtisanApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        Cache::flush();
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
            'slug' => 'plumbing-guest',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Leak fix',
            'slug' => 'leak-fix-guest',
            'price' => 5000,
            'avg_hours' => 1,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return compact('lga', 'cat', 'service');
    }

    private function approvedArtisanUser($lga, $cat, $service, array $userOverrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'user_type' => UserType::Artisan,
            'username' => 'artisan-'.uniqid(),
            'phone' => '+234801'.random_int(1000000, 9999999),
            'email' => 'artisan-'.uniqid().'@example.com',
        ], $userOverrides));

        $profile = ArtisanProfile::query()->create([
            'user_id' => $user->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $lga->id,
            'base_state_id' => $lga->state_id,
            'bio' => 'Experienced plumber.',
            'whatsapp_number' => '+2348020000000',
            'average_rating' => 4.5,
            'total_reviews' => 3,
        ]);

        ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'status' => 'active',
        ]);

        ArtisanPortfolioPhoto::query()->create([
            'artisan_profile_id' => $profile->id,
            'photo_url' => 'portfolio/test.jpg',
            'is_visible' => true,
            'sort_order' => 0,
        ]);

        return $user;
    }

    public function test_guest_can_list_approved_artisans_without_auth(): void
    {
        $x = $this->seedCatalog();
        $user = $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service'], [
            'name' => 'Ada Plumber',
            'username' => 'ada-plumber',
        ]);
        $profileId = (int) ArtisanProfile::query()->where('user_id', $user->id)->value('id');

        $res = $this->getJson('/api/v1/public/artisans')->assertOk();
        $json = $res->json('data');
        $rows = $json['data'] ?? [];

        $this->assertNotEmpty($rows);
        $this->assertSame($profileId, $rows[0]['id']);
        $this->assertSame('Ada Plumber', $rows[0]['name']);
        $this->assertSame('Plumbing', $rows[0]['category']);
        $this->assertSame('Ikeja', $rows[0]['base_lga_name']);
        $this->assertArrayHasKey('tier', $rows[0]);
        $this->assertArrayHasKey('total_jobs', $rows[0]);
        $this->assertArrayHasKey('portfolio_thumbnail', $rows[0]);
        $this->assertArrayNotHasKey('phone', $rows[0]);
        $this->assertArrayNotHasKey('email', $rows[0]);
        $this->assertArrayNotHasKey('whatsapp_number', $rows[0]);
        $this->assertArrayNotHasKey('nin', $rows[0]);
    }

    public function test_guest_show_returns_safe_fields_only(): void
    {
        $x = $this->seedCatalog();
        $user = $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service'], [
            'username' => 'guest-show',
        ]);

        $res = $this->getJson('/api/v1/public/artisans/guest-show')->assertOk();
        $data = $res->json('data.portfolio');

        $this->assertSame('Experienced plumber.', $data['bio']);
        $this->assertSame('Ikeja', $data['base_lga_name']);
        $this->assertNotEmpty($data['portfolio_images']);
        $this->assertNotEmpty($data['services']);
        $this->assertArrayHasKey('user', $data);
        $this->assertArrayNotHasKey('phone', $data['user'] ?? []);
        $this->assertArrayNotHasKey('email', $data['user'] ?? []);
        $this->assertArrayNotHasKey('phone', $data);
        $this->assertArrayNotHasKey('email', $data);
        $this->assertArrayNotHasKey('whatsapp_number', $data);
        $this->assertArrayNotHasKey('nin', $data);
        $this->assertArrayNotHasKey('work_address', $data);
    }

    public function test_guest_list_filters_by_category_and_search(): void
    {
        $x = $this->seedCatalog();
        $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service'], ['name' => 'Ada Plumber']);

        $otherCat = ServiceCategory::query()->create([
            'name' => 'Electrical',
            'slug' => 'electrical-guest',
            'is_active' => true,
            'sort_order' => 2,
        ]);
        $otherService = Service::query()->create([
            'service_category_id' => $otherCat->id,
            'name' => 'Wiring',
            'slug' => 'wiring-guest',
            'price' => 7000,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->approvedArtisanUser($x['lga'], $otherCat, $otherService, ['name' => 'Ben Electrician']);

        $byCategory = $this->getJson('/api/v1/public/artisans?service_category_id='.$x['cat']->id)->assertOk();
        $names = collect($byCategory->json('data.data'))->pluck('name')->all();
        $this->assertContains('Ada Plumber', $names);
        $this->assertNotContains('Ben Electrician', $names);

        $bySearch = $this->getJson('/api/v1/public/artisans?q=electrician')->assertOk();
        $searchNames = collect($bySearch->json('data.data'))->pluck('name')->all();
        $this->assertContains('Ben Electrician', $searchNames);
        $this->assertNotContains('Ada Plumber', $searchNames);
    }

    public function test_guest_list_paginates_fifteen_per_page(): void
    {
        $x = $this->seedCatalog();
        for ($i = 0; $i < 16; $i++) {
            $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service']);
        }

        $page1 = $this->getJson('/api/v1/public/artisans?page=1')->assertOk()->json('data');
        $page2 = $this->getJson('/api/v1/public/artisans?page=2')->assertOk()->json('data');

        $this->assertCount(15, $page1['data']);
        $this->assertSame(16, $page1['total']);
        $this->assertCount(1, $page2['data']);
    }

    public function test_guest_reviews_are_public_without_pii(): void
    {
        $x = $this->seedCatalog();
        $artisan = $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service'], ['username' => 'reviewed']);
        $profileId = (int) ArtisanProfile::query()->where('user_id', $artisan->id)->value('id');
        $customer = User::factory()->create([
            'user_type' => UserType::User,
            'name' => 'Customer One',
            'phone' => '+2348030000000',
            'email' => 'customer@example.com',
        ]);

        JobReview::query()->create([
            'artisan_profile_id' => $profileId,
            'customer_id' => $customer->id,
            'service_category_id' => $x['cat']->id,
            'rating' => 5,
            'comment' => 'Great work',
            'is_published' => true,
        ]);

        $res = $this->getJson('/api/v1/public/artisans/reviewed/reviews')->assertOk();
        $review = $res->json('data.data.0');

        $this->assertSame(5, $review['rating']);
        $this->assertSame('Great work', $review['comment']);
        $this->assertSame('Customer One', $review['customer']['name']);
        $this->assertArrayNotHasKey('phone', $review['customer']);
        $this->assertArrayNotHasKey('email', $review['customer']);
    }

    public function test_draft_artisans_are_not_exposed_to_guests(): void
    {
        $x = $this->seedCatalog();
        $user = User::factory()->create(['user_type' => UserType::Artisan, 'username' => 'draft-artisan']);
        ArtisanProfile::query()->create([
            'user_id' => $user->id,
            'profile_status' => 'draft',
            'base_lga_id' => $x['lga']->id,
            'base_state_id' => $x['lga']->state_id,
        ]);

        $this->getJson('/api/v1/public/artisans/draft-artisan')->assertNotFound();
    }
}
