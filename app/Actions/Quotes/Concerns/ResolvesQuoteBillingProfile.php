<?php

namespace App\Actions\Quotes\Concerns;

use App\Actions\Customers\SaveBillingProfile;
use App\Models\BillingProfile;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Validation\ValidationException;

trait ResolvesQuoteBillingProfile
{
    private function resolveBillingProfile(User $actor, int $customerId, ?int $billingProfileId): BillingProfile
    {
        $customer = Customer::query()->findOrFail($customerId);

        if ($billingProfileId === null) {
            return app(SaveBillingProfile::class)->sameAsCustomer($actor, $customer);
        }

        $profile = BillingProfile::query()
            ->where('customer_id', $customer->id)
            ->where('is_active', true)
            ->find($billingProfileId);

        if (! $profile instanceof BillingProfile) {
            throw ValidationException::withMessages([
                'billingProfileId' => 'Selecciona un perfil de facturacion activo del cliente.',
            ]);
        }

        return $profile;
    }
}
