<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MembershipTierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'description' => fake()->sentence(),
            'status' => 'active',
        ];
    }
}
