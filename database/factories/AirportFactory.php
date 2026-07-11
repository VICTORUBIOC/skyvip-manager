<?php

namespace Database\Factories;

use App\Models\Airport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Airport>
 */
class AirportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('D??#')),
            'name' => fake()->city().' Demo Airfield',
            'city' => fake()->city(),
            'country' => 'Ecuador',
            'is_active' => true,
        ];
    }
}
