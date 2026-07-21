<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\SemverCompare;
use PHPUnit\Framework\TestCase;

final class SemverCompareTest extends TestCase
{
    public function test_compare_patch_levels(): void
    {
        $this->assertSame(-1, SemverCompare::compare('1.1.2', '1.1.3'));
        $this->assertSame(0, SemverCompare::compare('1.1.3', '1.1.3'));
        $this->assertSame(1, SemverCompare::compare('1.2.0', '1.1.9'));
    }

    public function test_compare_multi_digit_segments(): void
    {
        $this->assertSame(-1, SemverCompare::compare('1.1.9', '1.1.10'));
        $this->assertSame(1, SemverCompare::compare('2.0.0', '1.99.99'));
    }
}
