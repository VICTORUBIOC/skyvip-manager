<?php

namespace App\Actions\Customers;

use App\Enums\Customers\CustomerType;
use App\Models\BillingProfile;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class SaveBillingProfile
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, Customer $customer, array $data, ?BillingProfile $profile = null): BillingProfile
    {
        Gate::forUser($actor)->authorize('update', $customer);

        return DB::transaction(function () use ($customer, $data, $profile): BillingProfile {
            $attributes = [
                'customer_id' => $customer->id,
                'profile_type' => CustomerType::from($data['profile_type']),
                'identification_type' => $data['identification_type'] ?? null,
                'identification_number' => $data['identification_number'] ?? null,
                'billing_name' => $data['billing_name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'is_active' => $data['is_active'] ?? true,
                'is_default' => $data['is_default'] ?? false,
                'notes' => $data['notes'] ?? null,
            ];

            if ($attributes['is_default']) {
                BillingProfile::query()
                    ->where('customer_id', $customer->id)
                    ->when($profile instanceof BillingProfile, fn ($query) => $query->whereKeyNot($profile->id))
                    ->update(['is_default' => false]);
            }

            if ($profile instanceof BillingProfile) {
                $profile->update($attributes);

                return $profile->refresh();
            }

            return BillingProfile::query()->create($attributes);
        });
    }

    public function sameAsCustomer(User $actor, Customer $customer): BillingProfile
    {
        Gate::forUser($actor)->authorize('update', $customer);

        return DB::transaction(function () use ($customer): BillingProfile {
            $existing = $customer->billingProfiles()
                ->where('is_default', true)
                ->first();

            $attributes = [
                'profile_type' => $customer->customer_type,
                'identification_type' => $customer->identification_type,
                'identification_number' => $customer->identification_number,
                'billing_name' => $customer->displayName(),
                'email' => $customer->email,
                'phone' => $customer->phone,
                'address' => $customer->address,
                'is_active' => true,
                'is_default' => true,
                'notes' => 'Perfil generado desde datos del cliente.',
            ];

            BillingProfile::query()
                ->where('customer_id', $customer->id)
                ->when($existing instanceof BillingProfile, fn ($query) => $query->whereKeyNot($existing->id))
                ->update(['is_default' => false]);

            if ($existing instanceof BillingProfile) {
                $existing->update($attributes);

                return $existing->refresh();
            }

            return $customer->billingProfiles()->create($attributes);
        });
    }
}
