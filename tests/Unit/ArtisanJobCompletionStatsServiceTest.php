<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Artisan\ArtisanJobCompletionStatsService;
use PHPUnit\Framework\TestCase;

final class ArtisanJobCompletionStatsServiceTest extends TestCase
{
    private ArtisanJobCompletionStatsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ArtisanJobCompletionStatsService;
    }

    public function test_rate_percent_when_no_jobs_defaults_to_100(): void
    {
        $this->assertSame(100, $this->service->ratePercent(0, 0));
    }

    public function test_rate_percent_rounds_completed_over_assigned(): void
    {
        $this->assertSame(75, $this->service->ratePercent(3, 4));
        $this->assertSame(100, $this->service->ratePercent(5, 5));
    }
}
