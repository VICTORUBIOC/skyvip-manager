<?php

namespace App\Actions\Customers;

use App\Enums\Customers\CustomerType;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class CreateCustomer
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, array $data): Customer
    {
        Gate::forUser($actor)->authorize('create', Customer::class);
        $this->assertUniqueIdentification($data['identification_number'] ?? null);

        return DB::transaction(fn (): Customer => Customer::query()->create($this->attributes($data)));
    }

    private function assertUniqueIdentification(?string $identificationNumber): void
    {
        if ($identificationNumber === null || $identificationNumber === '') {
            return;
        }

        if (Customer::query()->where('identification_number', $identificationNumber)->exists()) {
            throw ValidationException::withMessages([
                'identificationNumber' => 'Ya existe un cliente con esta identificacion.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $type = CustomerType::from($data['customer_type']);
        $name = $type === CustomerType::Company
            ? ($data['trade_name'] ?: $data['legal_name'])
            : trim(($data['first_name'] ?? '').' '.($data['last_name'] ?? ''));

        return [
            'customer_type' => $type,
            'identification_type' => $data['identification_type'] ?? null,
            'identification_number' => $data['identification_number'] ?? null,
            'first_name' => $type === CustomerType::Person ? ($data['first_name'] ?? null) : null,
            'last_name' => $type === CustomerType::Person ? ($data['last_name'] ?? null) : null,
            'legal_name' => $type === CustomerType::Company ? ($data['legal_name'] ?? null) : null,
            'trade_name' => $type === CustomerType::Company ? ($data['trade_name'] ?? null) : null,
            'name' => $name,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'document_reference' => $data['identification_number'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'notes' => $data['notes'] ?? null,
        ];
    }
}
