<?php

namespace Database\Factories;

use App\Models\Airport;
use App\Models\Route;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Route>
 */
class RouteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'origin_airport_id' => Airport::factory(),
            'destination_airport_id' => Airport::factory(),
            'name' => fake()->words(3, true),
            'is_active' => true,
        ];
    }
}
