<?php

namespace Database\Factories;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $first = fake()->firstName();
        $last = fake()->lastName();

        return [
            'first_name' => $first,
            'middle_name' => null,
            'last_name' => $last,
            'name' => trim($first.' '.$last),
            'phone' => '+234'.fake()->unique()->numerify('##########'),
            'email' => fake()->unique()->optional(0.7)->safeEmail(),
            'password' => 'password',
            'user_type' => UserType::User,
            'is_active' => true,
            'is_phone_verified' => true,
            'whatsapp_optin' => true,
            'remember_token' => Str::random(10),
        ];
    }
}
