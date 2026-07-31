<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WalletTopUpLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_wallet_top_up_callback_page_renders_with_reference(): void
    {
        $this->get('/wallet/top-up/callback?reference=TU-TESTREF123')
            ->assertOk()
            ->assertSee('Payment received', false)
            ->assertSee('TU-TESTREF123', false)
            ->assertSee('wallet_top_up_callback', false);
    }

    public function test_wallet_top_up_callback_accepts_trxref_query_param(): void
    {
        $this->get('/wallet/top-up/callback?trxref=TU-TRXREF456')
            ->assertOk()
            ->assertSee('TU-TRXREF456', false);
    }
}
