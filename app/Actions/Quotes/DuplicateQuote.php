<?php

namespace App\Actions\Quotes;

use App\Enums\Quotes\QuoteStatus;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DuplicateQuote
{
    public function handle(User $actor, Quote $quote): Quote
    {
        Gate::forUser($actor)->authorize('create', Quote::class);
        Gate::forUser($actor)->authorize('view', $quote);

        return DB::transaction(function () use ($quote): Quote {
            $quote->loadMissing('charges');

            $duplicate = Quote::query()->create([
                'customer_id' => $quote->customer_id,
                'billing_profile_id' => $quote->billing_profile_id,
                'billing_snapshot' => $quote->billing_snapshot,
                'student_id' => $quote->student_id,
                'tariff_version_id' => $quote->tariff_version_id,
                'aircraft_id' => $quote->aircraft_id,
                'route_id' => $quote->route_id,
                'flight_type_id' => $quote->flight_type_id,
                'status' => QuoteStatus::Draft,
                'quoted_flight_minutes' => $quote->quoted_flight_minutes,
                'quoted_hobbs_minutes' => $quote->quoted_hobbs_minutes,
                'base_amount' => $quote->base_amount,
                'discount_amount' => $quote->discount_amount,
                'tax_amount' => $quote->tax_amount,
                'surcharge_amount' => $quote->surcharge_amount,
                'total_amount' => $quote->total_amount,
                'currency' => $quote->currency,
                'pricing_snapshot' => $quote->pricing_snapshot,
                'expires_at' => $quote->expires_at,
                'notes' => $quote->notes,
            ]);

            $quote->charges->each(function ($charge) use ($duplicate): void {
                $duplicate->charges()->create([
                    'code' => $charge->code,
                    'name' => $charge->name,
                    'category' => $charge->category,
                    'amount' => $charge->amount,
                    'snapshot' => $charge->snapshot,
                    'sort_order' => $charge->sort_order,
                ]);
            });

            return $duplicate->refresh()->load(['charges']);
        });
    }
}
