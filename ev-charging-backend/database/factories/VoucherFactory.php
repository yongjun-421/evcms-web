<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class VoucherFactory extends Factory
{
  public function definition(): array
  {
    return [
      'code' => Str::upper(Str::random(8)),
      'name' => fake()->words(3, true),
      'claim_type' => 'Free Claim',
      'discount_type' => 'fixed',
      'discount_value' => 10,
      'min_spend' => 20,
      'total_stock' => 1000,
      'stock_left' => 1000,
      'usage_limit_per_user' => 1,
      'start_date' => now()->subDays(10),
      'end_date' => now()->addDays(30),
      'valid_days_after_claim' => 30,
      'status' => 'active',
    ];
  }
}
