<?php

namespace Database\Factories;

use App\Enums\Flights\FlightStatus;
use App\Models\Aircraft;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\FlightType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Flight>
 */
class FlightFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'aircraft_id' => Aircraft::factory(),
            'flight_type_id' => FlightType::factory(),
            'status' => FlightStatus::Scheduled->value,
            'scheduled_departure_at' => fake()->dateTimeBetween('+1 day', '+10 days'),
            'scheduled_arrival_at' => fake()->dateTimeBetween('+1 day', '+10 days'),
            'passenger_count' => fake()->numberBetween(0, 4),
        ];
    }
}
