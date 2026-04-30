<?php

namespace Database\Factories;

use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'remind_at' => now()->addDay(),
            'remindable_type' => null,
            'remindable_id' => null,
            'title' => fake()->sentence(3),
            'body' => null,
            'status' => PlanStatus::Pending,
            'sent_at' => null,
            'cancelled_at' => null,
            'meta' => null,
        ];
    }
}
