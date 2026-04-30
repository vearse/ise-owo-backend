<?php

namespace Database\Factories;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArtisanProfile>
 */
class ArtisanProfileFactory extends Factory
{
    protected $model = ArtisanProfile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['user_type' => UserType::Artisan]),
            'profile_status' => 'incomplete',
        ];
    }
}
