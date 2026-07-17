<?php

namespace Tests\Unit;

use App\Support\Identity\NinGenderExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NinGenderExtractorTest extends TestCase
{
    #[DataProvider('normalizeProvider')]
    public function test_normalize(string $input, ?string $expected): void
    {
        $this->assertSame($expected, NinGenderExtractor::normalize($input));
    }

    /**
     * @return array<string, array{0: string, 1: ?string}>
     */
    public static function normalizeProvider(): array
    {
        return [
            'male word' => ['male', 'Male'],
            'female word' => ['female', 'Female'],
            'single m' => ['m', 'Male'],
            'single f' => ['f', 'Female'],
            'empty' => ['   ', null],
        ];
    }

    public function test_from_entity_reads_gender_key(): void
    {
        $this->assertSame('Male', NinGenderExtractor::fromEntity(['gender' => 'Male']));
        $this->assertSame('Female', NinGenderExtractor::fromEntity(['sex' => 'f']));
    }

    public function test_from_provider_response_reads_nested_data(): void
    {
        $this->assertSame(
            'Female',
            NinGenderExtractor::fromProviderResponse([
                'status' => true,
                'data' => ['firstname' => 'Grace', 'gender' => 'Female'],
            ])
        );
    }
}
