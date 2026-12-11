<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProgramFactory extends Factory
{
  public function definition(): array
  {
    return [
      'name' => fake()->words(3, true) . ' Campaign',
      'status' => 'active',
      'program_type' => 'personal',
      'start_date' => now()->subMonths(1),
      'end_date' => now()->addMonths(5),
      'condition_type' => 'ON_REGISTRATION',
      'reward_issued_to' => 'target_user',
    ];
  }
}
