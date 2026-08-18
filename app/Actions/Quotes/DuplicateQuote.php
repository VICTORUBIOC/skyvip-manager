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
            $quote->loadMissing(['charges', 'associatedCosts', 'passengers']);

            $duplicate = Quote::query()->create([
                'customer_id' => $quote->customer_id,
                'billing_profile_id' => $quote->billing_profile_id,
                'billing_snapshot' => $quote->billing_snapshot,
                'student_id' => $quote->student_id,
                'tariff_version_id' => $quote->tariff_version_id,
                'aircraft_id' => $quote->aircraft_id,
                'route_id' => $quote->route_id,
                'flight_type_id' => $quote->flight_type_id,
                'passenger_count' => $quote->passengers->count(),
                'is_round_trip' => $quote->is_round_trip,
                'commercial_departure_at' => $quote->commercial_departure_at,
                'commercial_return_at' => $quote->commercial_return_at,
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

            $quote->associatedCosts->each(function ($cost) use ($duplicate): void {
                $duplicate->associatedCosts()->create([
                    'quote_cost_concept_id' => $cost->quote_cost_concept_id,
                    'code' => $cost->code,
                    'name' => $cost->name,
                    'category' => $cost->category,
                    'description' => $cost->description,
                    'quantity' => $cost->quantity,
                    'unit_amount' => $cost->unit_amount,
                    'total_amount' => $cost->total_amount,
                    'is_billable' => $cost->is_billable,
                    'is_internal_cost' => $cost->is_internal_cost,
                    'is_taxable' => $cost->is_taxable,
                    'notes' => $cost->notes,
                    'snapshot' => $cost->snapshot,
                    'sort_order' => $cost->sort_order,
                ]);
            });

            $quote->passengers->each(function ($passenger) use ($duplicate): void {
                $duplicate->passengers()->create([
                    'document_type' => $passenger->document_type->value,
                    'document_number' => $passenger->document_number,
                    'names' => $passenger->names,
                ]);
            });

            return $duplicate->refresh()->load(['charges', 'associatedCosts', 'passengers']);
        });
    }
}
