<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\ArtisanCertification;
use App\Models\ArtisanProfile;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class AdminCertificationNeedReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_mark_certification_need_review(): void
    {
        $user = User::factory()->create();
        $profile = ArtisanProfile::factory()->create(['user_id' => $user->id]);
        $category = ServiceCategory::query()->create([
            'name' => 'Electrical',
            'slug' => 'electrical-cert-'.uniqid(),
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $cert = ArtisanCertification::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_category_id' => $category->id,
            'title' => 'Wire cert',
            'issuing_body' => 'ABC',
            'issued_date' => now()->toDateString(),
            'file_url' => 'https://example.com/cert.png',
            'file_type' => 'png',
            'verification_status' => 'unverified',
            'is_visible' => false,
        ]);

        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.verification.certifications.need_review', $cert), [
                'admin_review_note' => 'Please upload clearer photo',
            ])
            ->assertRedirect();

        $cert->refresh();
        $this->assertSame('need_review', $cert->verification_status);
        $this->assertSame('Please upload clearer photo', $cert->admin_review_note);
    }
}
