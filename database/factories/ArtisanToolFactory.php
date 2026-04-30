<?php

namespace Database\Factories;

use App\Enums\ArtisanToolStatus;
use App\Models\ArtisanProfile;
use Illuminate\Support\Str;
use App\Models\ArtisanTool;
use App\Models\Tool;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArtisanTool>
 */
class ArtisanToolFactory extends Factory
{
    protected $model = ArtisanTool::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(2, true);

        return [
            'artisan_profile_id' => ArtisanProfile::factory(),
            'tool_id' => null,
            'name' => $name,
            'status' => ArtisanToolStatus::Planned,
        ];
    }

    public function fromCatalog(): static
    {
        return $this->state(function (array $attributes) {
            $name = 'Tool '.Str::random(6);
            $tool = Tool::query()->create([
                'name' => $name,
                'slug' => Str::slug($name.'-'.Str::random(4)),
                'icon' => null,
                'category' => 'Test',
                'is_active' => true,
            ]);

            return [
                'tool_id' => $tool->id,
                'name' => $tool->name,
            ];
        });
    }
}
