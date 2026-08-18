<?php

namespace App\Actions\Quotes;

use App\Actions\Quotes\Concerns\ResolvesQuoteBillingProfile;
use App\Actions\Quotes\Concerns\WritesQuoteCharges;
use App\Models\Quote;
use App\Models\User;
use App\Services\Pricing\QuotePricingService;
use App\ValueObjects\Quotes\QuoteData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateQuote
{
    use ResolvesQuoteBillingProfile;
    use WritesQuoteCharges;

    public function __construct(
        private readonly QuotePricingService $pricing,
        private readonly SyncQuoteAssociatedCosts $syncAssociatedCosts,
        private readonly SyncQuotePassengers $syncQuotePassengers,
    ) {}

    public function handle(User $actor, Quote $quote, QuoteData $data): Quote
    {
        Gate::forUser($actor)->authorize('update', $quote);

        return DB::transaction(function () use ($actor, $quote, $data): Quote {
            $price = $this->pricing->calculate($data->pricingInput());
            $billingProfile = $this->resolveBillingProfile($actor, $data->customerId, $data->billingProfileId);

            $quote->update([
                ...$price->quoteAttributes(),
                'customer_id' => $data->customerId,
                'billing_profile_id' => $billingProfile->id,
                'billing_snapshot' => $billingProfile->snapshot(),
                'student_id' => $data->studentId,
                'flight_type_id' => $data->flightTypeId,
                'passenger_count' => count($data->passengers),
                'is_round_trip' => $data->isRoundTrip,
                'commercial_departure_at' => $data->commercialDepartureAt,
                'commercial_return_at' => $data->isRoundTrip ? $data->commercialReturnAt : null,
                'expires_at' => $data->expiresAt,
                'notes' => $data->notes,
            ]);

            $this->replaceQuoteCharges($quote, $price);
            $this->syncAssociatedCosts->handle($quote, $data->associatedCosts, $price);
            $this->syncQuotePassengers->handle($quote, $data->passengers);

            return $quote->refresh()->load(['charges', 'associatedCosts', 'passengers']);
        });
    }
}
