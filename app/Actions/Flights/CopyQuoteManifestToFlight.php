<?php

namespace App\Actions\Flights;

use App\Models\Flight;
use App\Models\QuotePassenger;
use Illuminate\Support\Collection;

class CopyQuoteManifestToFlight
{
    /**
     * @param  Collection<int, QuotePassenger>  $passengers
     */
    public function handle(Flight $flight, Collection $passengers): void
    {
        $flight->passengers()->delete();
        $flight->passengers()->createMany($passengers->map(fn (QuotePassenger $passenger): array => [
            'quote_passenger_id' => $passenger->id,
            'document_type' => $passenger->document_type->value,
            'document_number' => $passenger->document_number,
            'names' => $passenger->names,
        ])->all());
    }
}
