<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Admin\KycAdminFormatter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class KycAgeBandTest extends TestCase
{
    #[Test]
    #[DataProvider('ageBands')]
    public function age_band_label_matches_privacy_buckets(int $age, string $expected): void
    {
        $this->assertSame($expected, KycAdminFormatter::ageBandLabel($age));
    }

    /**
     * @return array<string, array{0:int,1:string}>
     */
    public static function ageBands(): array
    {
        return [
            'early 20s start' => [20, 'Early 20s'],
            'early 20s end' => [23, 'Early 20s'],
            'mid 20s start' => [24, 'Mid 20s'],
            'mid 20s end' => [27, 'Mid 20s'],
            'late 20s start' => [28, 'Late 20s'],
            'late 20s end' => [29, 'Late 20s'],
            'early 30s' => [31, 'Early 30s'],
            'mid 30s' => [35, 'Mid 30s'],
            'late 40s' => [49, 'Late 40s'],
            'early teens' => [13, 'Early teens'],
            'mid teens' => [15, 'Mid teens'],
            'late teens' => [19, 'Late teens'],
            'under 13' => [12, 'Under 13'],
        ];
    }
}
