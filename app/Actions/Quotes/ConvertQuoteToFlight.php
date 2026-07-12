<?php

namespace App\Actions\Quotes;

use App\Enums\Flights\FlightStatus;
use App\Enums\Quotes\QuoteStatus;
use App\Models\Flight;
use App\Models\Quote;
use App\Models\User;
use App\ValueObjects\Quotes\QuoteConversionData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class ConvertQuoteToFlight
{
    public function handle(User $actor, Quote $quote, QuoteConversionData $data): Flight
    {
        Gate::forUser($actor)->authorize('convert', $quote);

        return DB::transaction(function () use ($actor, $quote, $data): Flight {
            /** @var Quote $lockedQuote */
            $lockedQuote = Quote::query()
                ->with(['flight'])
                ->whereKey($quote->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedQuote->status === QuoteStatus::Converted) {
                return $this->convertedFlight($lockedQuote);
            }

            if (! in_array($lockedQuote->status, [QuoteStatus::Draft, QuoteStatus::Sent], true)) {
                throw new RuntimeException('Only draft or sent quotes can be converted to flights.');
            }

            $flightTypeId = $data->flightTypeId ?? $lockedQuote->flight_type_id;

            if ($lockedQuote->aircraft_id === null || $flightTypeId === null) {
                throw new RuntimeException('Quote must have aircraft and flight type before conversion.');
            }

            $flight = Flight::query()->create([
                'quote_id' => $lockedQuote->id,
                'customer_id' => $lockedQuote->customer_id,
                'student_id' => $lockedQuote->student_id,
                'aircraft_id' => $lockedQuote->aircraft_id,
                'route_id' => $lockedQuote->route_id,
                'flight_type_id' => $flightTypeId,
                'pilot_id' => $data->pilotId,
                'instructor_id' => $data->instructorId,
                'status' => FlightStatus::PendingAssignment,
                'scheduled_departure_at' => $data->scheduledDepartureAt === null ? null : $this->utc($data->scheduledDepartureAt),
                'scheduled_arrival_at' => $data->scheduledArrivalAt === null ? null : $this->utc($data->scheduledArrivalAt),
                'passenger_count' => $data->passengerCount,
                'dispatch_notes' => $data->dispatchNotes,
            ]);

            $flight->statusHistory()->create([
                'from_status' => null,
                'to_status' => FlightStatus::PendingAssignment,
                'changed_by_user_id' => $actor->id,
                'notes' => 'Vuelo creado desde cotizacion convertida.',
            ]);

            $fromStatus = $lockedQuote->status;

            $lockedQuote->forceFill([
                'status' => QuoteStatus::Converted,
                'approved_at' => $lockedQuote->approved_at ?? now(),
                'converted_at' => now(),
            ])->save();

            $lockedQuote->statusHistory()->create([
                'from_status' => $fromStatus,
                'to_status' => QuoteStatus::Converted,
                'changed_by_user_id' => $actor->id,
                'notes' => 'Cotizacion convertida a vuelo.',
            ]);

            return $flight->refresh()->load(['quote', 'statusHistory']);
        });
    }

    private function convertedFlight(Quote $quote): Flight
    {
        $flight = $quote->flight;

        if ($flight instanceof Flight) {
            return $flight->load(['quote', 'statusHistory']);
        }

        throw new RuntimeException('Converted quote does not have an associated flight.');
    }

    private function utc($date): CarbonImmutable
    {
        return CarbonImmutable::instance($date)->utc();
    }
}
