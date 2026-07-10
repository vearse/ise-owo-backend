<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminUnauthorizedPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_inertia_admin_requests_render_custom_unauthorized_page(): void
    {
        $response = $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => '1',
        ])->get('/admin');

        $response->assertUnauthorized();
        $response->assertJson([
            'component' => 'Errors/Unauthorized',
        ]);
    }
}
