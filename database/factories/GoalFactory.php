<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GoalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nama' => $this->faker->words(2, true),
            'icon' => '🎯',
            'target_rp' => $this->faker->randomFloat(2, 50000000, 500000000),
            'deadline' => $this->faker->dateTimeBetween('+1 year', '+5 years')->format('Y-m-d'),
            'catatan' => null,
        ];
    }
}