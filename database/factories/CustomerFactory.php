<?php

namespace Database\Factories;

use App\Enums\Customers\CustomerType;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstName = fake()->firstName();
        $lastName = fake()->lastName();
        $identification = 'DEMO-'.fake()->unique()->numerify('#####');

        return [
            'customer_type' => CustomerType::Person,
            'identification_type' => 'demo_id',
            'identification_number' => $identification,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'legal_name' => null,
            'trade_name' => null,
            'name' => "{$firstName} {$lastName}",
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->streetAddress(),
            'document_reference' => $identification,
            'is_active' => true,
        ];
    }

    public function company(): self
    {
        return $this->state(function (): array {
            $legalName = fake()->company().' Demo';
            $identification = 'RUC-DEMO-'.fake()->unique()->numerify('#####');

            return [
                'customer_type' => CustomerType::Company,
                'identification_type' => 'demo_ruc',
                'identification_number' => $identification,
                'first_name' => null,
                'last_name' => null,
                'legal_name' => $legalName,
                'trade_name' => $legalName,
                'name' => $legalName,
                'document_reference' => $identification,
            ];
        });
    }
}
