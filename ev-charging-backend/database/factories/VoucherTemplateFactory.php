<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class VoucherTemplateFactory extends Factory
{
  public function definition(): array
  {
    return [
      'name' => fake()->words(3, true) . ' Template',
      'description' => fake()->sentence(),
      'terms' => "1. Valid for one time use.\n2. Non-refundable.",
      'claim_type' => fake()->randomElement(['Free Claim', 'By Points']),
      'points_required' => 0,
      'discount_type' => fake()->randomElement(['fixed', 'percentage']),
      'discount_value' => fake()->numberBetween(5, 50),
      'min_spend' => fake()->numberBetween(0, 100),
      'usage_limit_per_user' => 1,
      'valid_days_after_claim' => 30,
    ];
  }
}
