<?php

namespace Database\Factories;

use App\Models\FlightType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FlightType>
 */
class FlightTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('D??')),
            'name' => fake()->words(2, true),
            'is_training' => false,
            'is_active' => true,
        ];
    }
}
