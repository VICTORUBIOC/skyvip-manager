<?php

namespace App\Actions\Quotes;

use App\Actions\Alerts\EvaluateFlightAlertsAction;
use App\Actions\Checklists\GenerateFlightChecklist;
use App\Enums\Flights\FlightStatus;
use App\Enums\Quotes\QuoteStatus;
use App\Models\Flight;
use App\Models\Quote;
use App\Models\User;
use App\Services\Scheduling\FlightConflictDetector;
use App\ValueObjects\Flights\FlightData;
use App\ValueObjects\Quotes\QuoteConversionData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class ConvertQuoteToFlight
{
    public function __construct(
        private readonly GenerateFlightChecklist $generateFlightChecklist,
        private readonly EvaluateFlightAlertsAction $evaluateFlightAlerts,
        private readonly FlightConflictDetector $conflicts,
    ) {}

    public function handle(User $actor, Quote $quote, QuoteConversionData $data): Flight
    {
        Gate::forUser($actor)->authorize('convert', $quote);

        $flightTypeId = $data->flightTypeId ?? $quote->flight_type_id;

        if (
            $quote->status !== QuoteStatus::Converted
            && $quote->aircraft_id !== null
            && $flightTypeId !== null
            && ! Flight::query()->where('quote_id', $quote->id)->exists()
        ) {
            $flightData = $this->flightData($quote, $data, $flightTypeId);

            if ($flightData instanceof FlightData) {
                $this->conflicts->assertNoConflicts($flightData);
            }
        }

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

            $existingFlight = Flight::query()
                ->where('quote_id', $lockedQuote->id)
                ->first();

            if ($existingFlight instanceof Flight) {
                $this->markQuoteConverted($actor, $lockedQuote, 'Cotizacion ya tenia vuelo asociado; se reutiliza vuelo existente.');

                return $existingFlight->load(['quote', 'statusHistory']);
            }

            if (! in_array($lockedQuote->status, [QuoteStatus::Draft, QuoteStatus::Sent], true)) {
                throw new RuntimeException('Only draft or sent quotes can be converted to flights.');
            }

            $flightTypeId = $data->flightTypeId ?? $lockedQuote->flight_type_id;

            if ($lockedQuote->aircraft_id === null || $flightTypeId === null) {
                throw new RuntimeException('Quote must have aircraft and flight type before conversion.');
            }

            $flightData = $this->flightData($lockedQuote, $data, $flightTypeId);

            if ($flightData instanceof FlightData) {
                $this->conflicts->assertNoConflicts($flightData, lockForUpdate: true);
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

            $this->markQuoteConverted($actor, $lockedQuote, 'Cotizacion convertida a vuelo.');

            $this->generateFlightChecklist->handle($flight);
            $this->evaluateFlightAlerts->handle($flight->refresh());

            return $flight->refresh()->load(['quote', 'statusHistory']);
        });
    }

    private function flightData(Quote $quote, QuoteConversionData $data, int $flightTypeId): ?FlightData
    {
        if ($data->scheduledDepartureAt === null) {
            return null;
        }

        return new FlightData(
            customerId: $quote->customer_id,
            aircraftId: $quote->aircraft_id,
            flightTypeId: $flightTypeId,
            scheduledDepartureAt: $data->scheduledDepartureAt,
            scheduledArrivalAt: $data->scheduledArrivalAt,
            quoteId: $quote->id,
            studentId: $quote->student_id,
            routeId: $quote->route_id,
            pilotId: $data->pilotId,
            instructorId: $data->instructorId,
            passengerCount: $data->passengerCount,
            dispatchNotes: $data->dispatchNotes,
        );
    }

    private function convertedFlight(Quote $quote): Flight
    {
        $flight = $quote->flight;

        if ($flight instanceof Flight) {
            return $flight->load(['quote', 'statusHistory']);
        }

        throw new RuntimeException('Converted quote does not have an associated flight.');
    }

    private function markQuoteConverted(User $actor, Quote $quote, string $notes): void
    {
        if ($quote->status === QuoteStatus::Converted) {
            return;
        }

        $fromStatus = $quote->status;

        $quote->forceFill([
            'status' => QuoteStatus::Converted,
            'approved_at' => $quote->approved_at ?? now(),
            'converted_at' => $quote->converted_at ?? now(),
        ])->save();

        $quote->statusHistory()->create([
            'from_status' => $fromStatus,
            'to_status' => QuoteStatus::Converted,
            'changed_by_user_id' => $actor->id,
            'notes' => $notes,
        ]);
    }

    private function utc($date): CarbonImmutable
    {
        return CarbonImmutable::instance($date)->utc();
    }
}
