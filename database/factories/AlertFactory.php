<?php

namespace Database\Factories;

use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertStatus;
use App\Models\Alert;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alert>
 */
class AlertFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'severity' => AlertSeverity::Info->value,
            'title' => fake()->sentence(3),
            'message' => fake()->sentence(),
            'status' => AlertStatus::Open->value,
        ];
    }
}
