<?php

namespace Database\Factories;

use App\Models\Station;
use Illuminate\Database\Eloquent\Factories\Factory;

class StationFactory extends Factory
{
    protected $model = Station::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company() . ' Charging Station',
            'operator' => fake()->company(),
            'address' => fake()->streetAddress() . ', ' . fake()->city() . ', ' . fake()->state(),
            'picture' => 'stations/default.jpg',
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'operating_hours' => '24 Hours',
        ];
    }
}
