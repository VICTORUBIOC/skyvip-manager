<?php

namespace Database\Factories;

use App\Models\Aircraft;
use App\Models\AircraftModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Aircraft>
 */
class AircraftFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'aircraft_model_id' => AircraftModel::factory(),
            'registration' => 'HC-'.fake()->unique()->lexify('???'),
            'display_name' => fake()->words(2, true),
            'current_hobbs_hours' => fake()->randomFloat(2, 0, 500),
            'current_flight_hours' => fake()->randomFloat(2, 0, 500),
            'is_active' => true,
        ];
    }
}
