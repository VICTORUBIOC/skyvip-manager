<?php

namespace App\Filament\Pages;

use App\Enums\Quotes\QuoteStatus;
use App\Models\Quote;
use BackedEnum;

class EditQuote extends NewQuote
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?string $slug = 'quotes/{record}/edit';

    public function mount(int|string|null $record = null): void
    {
        $quote = Quote::query()->with(['associatedCosts', 'passengers'])->findOrFail($record);

        abort_unless(auth()->user()?->can('update', $quote), 403);
        abort_unless($quote->status === QuoteStatus::Draft, 403);

        $this->quoteId = $quote->id;
        $this->customerId = $quote->customer_id;
        $this->studentId = $quote->student_id;
        $this->flightTypeId = $quote->flight_type_id;
        $this->passengers = $quote->passengers
            ->map(fn ($passenger): array => [
                'documentType' => $passenger->document_type->value,
                'documentNumber' => $passenger->document_number,
                'names' => $passenger->names,
            ])
            ->all();
        $this->passengerCount = count($this->passengers);
        $this->isRoundTrip = $quote->is_round_trip;
        $this->commercialDepartureAt = $this->localInputFromQuote($quote, 'commercial_departure_at');
        $this->commercialReturnAt = $this->localInputFromQuote($quote, 'commercial_return_at');
        $this->notes = $quote->notes;
        $this->routeId = $quote->route_id;
        $this->aircraftId = $quote->aircraft_id;
        $this->flightMinutes = $quote->quoted_flight_minutes;
        $this->discountAmount = (string) $quote->discount_amount;
        $this->taxPercentage = (string) data_get($quote->pricing_snapshot, 'tax.percentage', '0.000');
        $this->associatedCosts = $quote->associatedCosts
            ->map(fn ($cost): array => [
                'conceptId' => $cost->quote_cost_concept_id,
                'description' => $cost->description,
                'quantity' => $cost->quantity,
                'unitAmount' => $cost->unit_amount,
                'isBillable' => $cost->is_billable,
                'isInternalCost' => $cost->is_internal_cost,
                'isTaxable' => $cost->is_taxable,
                'notes' => $cost->notes,
            ])
            ->all();
    }

    public function getTitle(): string
    {
        return 'Editar cotizacion';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }
}
