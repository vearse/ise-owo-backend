<?php

namespace Tests\Unit;

use App\Models\Service;
use App\Models\ServicePackage;
use App\Services\Jobs\SuggestedPriceCalculator;
use Tests\TestCase;

class SuggestedPriceCalculatorTest extends TestCase
{
    public function test_uses_package_price_and_hours(): void
    {
        $calc = new SuggestedPriceCalculator;
        $service = new Service(['price' => 100, 'avg_hours' => 1]);
        $package = new ServicePackage(['price' => 5000, 'estimated_hours' => 2.5]);

        $out = $calc->forJob($service, $package, '3');

        $this->assertSame('5000.00', $out['suggested']);
        $this->assertSame('2.50', $out['duration_hours']);
    }

    public function test_falls_back_to_service_hourly_style(): void
    {
        $calc = new SuggestedPriceCalculator;
        $service = new Service(['price' => 100, 'avg_hours' => 2]);

        $out = $calc->forJob($service, null, '4');

        $this->assertSame('400', $out['suggested']);
    }
}
