<?php

namespace Database\Factories;

use App\Models\Charger;
use App\Models\Station;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChargerFactory extends Factory
{
    protected $model = Charger::class;

    public function definition(): array
    {
        return [
            'station_id' => Station::factory(),
            'connector_type' => $this->faker->randomElement(['Type 2', 'CCS', 'CHAdeMO']),
            'power_output' => $this->faker->randomFloat(2, 7, 350),
            'status' => $this->faker->randomElement([
                Charger::STATUS_AVAILABLE,
                Charger::STATUS_OCCUPIED,
                Charger::STATUS_UNAVAILABLE,
            ]),
            'fee' => $this->faker->randomFloat(2, 0.10, 0.50),
            'operational_status' => 'Operational',
            'charge_point_id' => 'CP_' . $this->faker->unique()->numerify('######'),
            'model' => $this->faker->randomElement(['Model X', 'Model Y', 'Model Z']),
            'vendor' => $this->faker->randomElement(['Vendor A', 'Vendor B', 'Vendor C']),
            'firmware_version' => $this->faker->randomElement(['1.0.0', '1.1.0', '2.0.0']),
        ];
    }
    
    /**
     * Indicate that the charger is available
     */
    public function available(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Charger::STATUS_AVAILABLE,
        ]);
    }
    
    /**
     * Indicate that the charger is occupied
     */
    public function occupied(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Charger::STATUS_OCCUPIED,
        ]);
    }
    
    /**
     * Indicate that the charger is unavailable
     */
    public function unavailable(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Charger::STATUS_UNAVAILABLE,
        ]);
    }
}
