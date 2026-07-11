<?php

namespace Database\Factories;

use App\Models\AircraftModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AircraftModel>
 */
class AircraftModelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'manufacturer' => 'Demo Aviation',
            'name' => fake()->unique()->words(2, true),
            'variant' => fake()->optional()->bothify('V-##'),
            'icao_type_code' => fake()->optional()->bothify('D###'),
        ];
    }
}
