<?php

namespace App\Actions\Quotes;

use App\Enums\Quotes\QuoteDocumentType;
use App\Models\Quote;
use App\Models\QuoteDocument;
use App\Models\User;
use App\Services\Scheduling\FlightDateTimeConverter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class GenerateQuotePdf
{
    public function handle(User $actor, Quote $quote, QuoteDocumentType $type): QuoteDocument
    {
        Gate::forUser($actor)->authorize('generateDocument', $quote);

        return DB::transaction(function () use ($actor, $quote, $type): QuoteDocument {
            /** @var Quote $lockedQuote */
            $lockedQuote = Quote::query()
                ->with($this->relations())
                ->whereKey($quote->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->validateQuoteIsReady($lockedQuote);

            $version = ((int) QuoteDocument::query()
                ->where('quote_id', $lockedQuote->id)
                ->where('type', $type->value)
                ->max('version')) + 1;
            $filename = sprintf('cotizacion-skyvip-%06d-%s-v%d.pdf', $lockedQuote->id, $type->value, $version);
            $path = 'quotes/'.$lockedQuote->id.'/'.$filename;
            $snapshot = $this->snapshot($lockedQuote, $type);
            $contents = Pdf::loadView('pdf.quotes.show', [
                'documentType' => $type,
                'snapshot' => $snapshot,
            ])->setPaper('a4')->output();

            QuoteDocument::query()
                ->where('quote_id', $lockedQuote->id)
                ->where('type', $type->value)
                ->where('is_current', true)
                ->update(['is_current' => false]);

            if (! Storage::disk('local')->put($path, $contents)) {
                throw new RuntimeException('No fue posible almacenar el PDF de la cotización.');
            }

            return QuoteDocument::query()->create([
                'quote_id' => $lockedQuote->id,
                'type' => $type->value,
                'version' => $version,
                'filename' => $filename,
                'path' => $path,
                'mime_type' => 'application/pdf',
                'is_current' => true,
                'generated_by_user_id' => $actor->id,
                'generated_at' => now(),
                'snapshot' => $snapshot,
            ])->refresh()->load('generatedBy');
        });
    }

    /** @return list<string> */
    private function relations(): array
    {
        return [
            'customer', 'student', 'aircraft.aircraftModel', 'route.originAirport', 'route.destinationAirport',
            'flightType', 'associatedCosts', 'passengers',
        ];
    }

    private function validateQuoteIsReady(Quote $quote): void
    {
        $missing = [];

        if ($quote->customer === null || blank($quote->customer->name)) {
            $missing[] = 'cliente';
        }

        if ($quote->flightType === null || blank($quote->flightType->name)) {
            $missing[] = 'tipo de vuelo';
        }

        if ($quote->route === null || blank($quote->route->name)) {
            $missing[] = 'ruta';
        }

        if ($quote->route?->originAirport === null) {
            $missing[] = 'origen de ruta';
        }

        if ($quote->route?->destinationAirport === null) {
            $missing[] = 'destino de ruta';
        }

        if ($quote->aircraft === null || blank($quote->aircraft->registration)) {
            $missing[] = 'aeronave';
        }

        if ((int) $quote->passenger_count < 1) {
            $missing[] = 'cantidad de pasajeros';
        }

        if ((int) $quote->quoted_flight_minutes < 1) {
            $missing[] = 'tiempo estimado';
        }

        if (blank($quote->currency)) {
            $missing[] = 'moneda';
        }

        if ($quote->pricing_snapshot === null) {
            $missing[] = 'snapshot de tarifa';
        }

        if ($quote->billing_snapshot === null) {
            $missing[] = 'datos de facturación';
        }

        if ($missing !== []) {
            throw new InvalidArgumentException('Falta en la cotización: '.implode(', ', $missing).'.');
        }
    }

    /** @return array<string, mixed> */
    private function snapshot(Quote $quote, QuoteDocumentType $type): array
    {
        $costs = $quote->associatedCosts->map(fn ($cost): array => [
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
        ])->all();

        return [
            'type' => $type->value,
            'generated_at' => now()->timezone('America/Guayaquil')->format('d/m/Y H:i'),
            'quote' => [
                'id' => $quote->id,
                'status' => $quote->status->value,
                'expires_at' => $quote->expires_at?->timezone('America/Guayaquil')->format('d/m/Y'),
                'currency' => $quote->currency,
                'is_round_trip' => $quote->is_round_trip,
                'notes' => $quote->notes,
            ],
            'customer' => ['name' => $quote->customer?->name, 'email' => $quote->customer?->email, 'phone' => $quote->customer?->phone],
            'service' => [
                'flight_type' => $quote->flightType?->name,
                'student' => $quote->student?->name,
                'route' => $quote->route?->name,
                'origin' => $quote->route?->originAirport?->name,
                'destination' => $quote->route?->destinationAirport?->name,
                'aircraft' => $quote->aircraft?->registration,
                'aircraft_model' => $quote->aircraft?->aircraftModel?->name,
                'flight_minutes' => $quote->quoted_flight_minutes,
                'passenger_count' => $quote->passenger_count,
                'passengers' => $quote->passengers->map(fn ($passenger): array => [
                    'document_type' => $passenger->document_type->label(),
                    'document_number' => $passenger->document_number,
                    'names' => $passenger->names,
                ])->all(),
                'commercial_departure_at' => $this->commercialDate($quote, 'commercial_departure_at'),
                'commercial_return_at' => $this->commercialDate($quote, 'commercial_return_at'),
            ],
            'billing' => $quote->billing_snapshot,
            'pricing' => [
                'base_amount' => $quote->base_amount,
                'discount_amount' => $quote->discount_amount,
                'surcharge_amount' => $quote->surcharge_amount,
                'subtotal_amount' => $this->subtotal($quote),
                'tax_amount' => $quote->tax_amount,
                'total_amount' => $quote->total_amount,
                'payment_method' => data_get($quote->pricing_snapshot, 'payment_method.name'),
                'tax_percentage' => data_get($quote->pricing_snapshot, 'tax.percentage'),
                'internal_cost_amount' => data_get($quote->pricing_snapshot, 'summary.internal_costs', '0.00'),
                'estimated_cost_amount' => data_get($quote->pricing_snapshot, 'summary.estimated_cost', '0.00'),
                'estimated_margin_amount' => data_get($quote->pricing_snapshot, 'summary.estimated_margin', '0.00'),
            ],
            'costs' => $costs,
        ];
    }

    private function subtotal(Quote $quote): string
    {
        $cents = $this->cents((string) $quote->base_amount)
            - $this->cents((string) $quote->discount_amount)
            + $this->cents((string) $quote->surcharge_amount);

        return sprintf('%d.%02d', intdiv($cents, 100), abs($cents % 100));
    }

    private function commercialDate(Quote $quote, string $attribute): ?string
    {
        $value = app(FlightDateTimeConverter::class)
            ->formatRawUtcAttribute($quote, $attribute, 'd/m/Y · H:i', '');

        return $value !== '' ? $value : null;
    }

    private function cents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }
}
