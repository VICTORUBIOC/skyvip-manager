<?php

namespace App\Actions\Quotes;

use App\Actions\Alerts\EvaluateFlightAlertsAction;
use App\Actions\Checklists\GenerateFlightChecklist;
use App\Actions\Flights\CopyQuoteManifestToFlight;
use App\Enums\Flights\FlightStatus;
use App\Enums\Quotes\QuoteStatus;
use App\Models\Flight;
use App\Models\FlightOperation;
use App\Models\Quote;
use App\Models\QuoteFlightPattern;
use App\Models\QuoteFlightPatternLeg;
use App\Models\Route;
use App\Models\User;
use App\Services\Scheduling\FlightConflictDetector;
use App\ValueObjects\Flights\FlightData;
use App\ValueObjects\Quotes\QuoteConversionData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use RuntimeException;

class ConvertQuoteToFlight
{
    public function __construct(
        private readonly GenerateFlightChecklist $generateFlightChecklist,
        private readonly EvaluateFlightAlertsAction $evaluateFlightAlerts,
        private readonly FlightConflictDetector $conflicts,
        private readonly CopyQuoteManifestToFlight $copyQuoteManifest,
    ) {}

    public function handle(User $actor, Quote $quote, QuoteConversionData $data): Flight
    {
        Gate::forUser($actor)->authorize('convert', $quote);

        $flightTypeId = $data->flightTypeId ?? $quote->flight_type_id;
        if ($quote->status !== QuoteStatus::Converted && ! $quote->flights()->exists() && $flightTypeId !== null) {
            $flightData = $this->flightData($quote, $data, $flightTypeId);
            if ($flightData instanceof FlightData) {
                $this->conflicts->assertNoConflicts($flightData);
            }
        }

        return DB::transaction(function () use ($actor, $quote, $data): Flight {
            /** @var Quote $lockedQuote */
            $lockedQuote = Quote::query()
                ->with(['flights', 'operation.flights', 'passengers'])
                ->whereKey($quote->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedQuote->status === QuoteStatus::Converted) {
                return $this->convertedFlight($lockedQuote);
            }

            if ($lockedQuote->flights->isNotEmpty()) {
                $this->markQuoteConverted($actor, $lockedQuote, 'Cotización ya tenía vuelos asociados; se reutiliza la operación existente.');

                return $lockedQuote->flights->first()->load(['quote', 'statusHistory', 'operation.flights']);
            }

            if (! in_array($lockedQuote->status, [QuoteStatus::Draft, QuoteStatus::Sent], true)) {
                throw new RuntimeException('Solo las cotizaciones en borrador o enviadas pueden convertirse a vuelos.');
            }

            $flightTypeId = $data->flightTypeId ?? $lockedQuote->flight_type_id;
            if ($lockedQuote->aircraft_id === null || $flightTypeId === null || $lockedQuote->route_id === null) {
                throw new RuntimeException('La cotización requiere aeronave, ruta y tipo de vuelo antes de convertirse.');
            }

            if ($lockedQuote->passengers->isEmpty()) {
                throw new RuntimeException('La cotización debe tener al menos un pasajero válido antes de convertirse.');
            }

            $flightData = $this->flightData($lockedQuote, $data, $flightTypeId);
            if ($flightData instanceof FlightData) {
                $this->conflicts->assertNoConflicts($flightData, lockForUpdate: true);
            }

            $pattern = $this->patternFor($lockedQuote);
            $operation = FlightOperation::query()->create([
                'quote_id' => $lockedQuote->id,
                'quote_flight_pattern_id' => $pattern->id,
            ]);

            $flights = $pattern->legs->map(function (QuoteFlightPatternLeg $leg) use ($actor, $lockedQuote, $data, $flightTypeId, $operation): Flight {
                $scheduledDepartureAt = $this->scheduledDepartureForLeg($lockedQuote, $data, $leg);

                $flight = Flight::query()->create([
                    'quote_id' => $lockedQuote->id,
                    'flight_operation_id' => $operation->id,
                    'leg_number' => $leg->sequence,
                    'customer_id' => $lockedQuote->customer_id,
                    'student_id' => $lockedQuote->student_id,
                    'aircraft_id' => $lockedQuote->aircraft_id,
                    'route_id' => $this->routeForLeg($lockedQuote, $leg)->id,
                    'flight_type_id' => $flightTypeId,
                    'pilot_id' => $leg->sequence === 1 ? $data->pilotId : null,
                    'instructor_id' => $leg->sequence === 1 ? $data->instructorId : null,
                    'status' => FlightStatus::PendingAssignment,
                    'scheduled_departure_at' => $scheduledDepartureAt !== null ? $this->utc($scheduledDepartureAt) : null,
                    'scheduled_arrival_at' => $leg->sequence === 1 && $data->scheduledArrivalAt !== null ? $this->utc($data->scheduledArrivalAt) : null,
                    'passenger_count' => $lockedQuote->passengers->count(),
                    'dispatch_notes' => $data->dispatchNotes,
                ]);

                $flight->statusHistory()->create([
                    'from_status' => null,
                    'to_status' => FlightStatus::PendingAssignment,
                    'changed_by_user_id' => $actor->id,
                    'notes' => 'Tramo '.$leg->sequence.' creado desde cotización convertida.',
                ]);

                $this->copyQuoteManifest->handle($flight, $lockedQuote->passengers);

                $this->generateFlightChecklist->handle($flight);
                $this->evaluateFlightAlerts->handle($flight->refresh());

                return $flight;
            });

            $this->markQuoteConverted($actor, $lockedQuote, 'Cotización convertida a operación de vuelos.');

            return $flights->first()->refresh()->load(['quote.passengers', 'passengers', 'statusHistory', 'operation.flights']);
        });
    }

    private function patternFor(Quote $quote): QuoteFlightPattern
    {
        $pattern = QuoteFlightPattern::query()
            ->with('legs')
            ->where('is_active', true)
            ->where('is_round_trip', $quote->is_round_trip)
            ->orderBy('id')
            ->first();

        if (! $pattern instanceof QuoteFlightPattern || $pattern->legs->isEmpty()) {
            throw new InvalidArgumentException('No existe una configuración activa de tramos para este tipo de cotización.');
        }

        return $pattern;
    }

    private function routeForLeg(Quote $quote, QuoteFlightPatternLeg $leg): Route
    {
        $route = $quote->route;
        if (! $route instanceof Route) {
            throw new InvalidArgumentException('La cotización no tiene una ruta válida para generar sus tramos.');
        }

        return match ($leg->route_strategy) {
            'quoted_route' => $route,
            'reverse_route' => Route::query()
                ->where('origin_airport_id', $route->destination_airport_id)
                ->where('destination_airport_id', $route->origin_airport_id)
                ->where('is_active', true)
                ->first() ?? throw new InvalidArgumentException('No existe una ruta activa de regreso para la cotización marcada como ida y vuelta.'),
            default => throw new InvalidArgumentException('La configuración de tramos contiene una estrategia de ruta no válida.'),
        };
    }

    private function flightData(Quote $quote, QuoteConversionData $data, int $flightTypeId): ?FlightData
    {
        $scheduledDepartureAt = $data->scheduledDepartureAt ?? $quote->commercial_departure_at;

        if ($scheduledDepartureAt === null) {
            return null;
        }

        return new FlightData(
            customerId: $quote->customer_id,
            aircraftId: $quote->aircraft_id,
            flightTypeId: $flightTypeId,
            scheduledDepartureAt: $scheduledDepartureAt,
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
        $flight = $quote->flights->first() ?? $quote->flight;
        if ($flight instanceof Flight) {
            return $flight->load(['quote', 'statusHistory', 'operation.flights']);
        }

        throw new RuntimeException('La cotización convertida no tiene vuelos asociados.');
    }

    private function scheduledDepartureForLeg(Quote $quote, QuoteConversionData $data, QuoteFlightPatternLeg $leg)
    {
        if ($leg->sequence === 1) {
            return $data->scheduledDepartureAt ?? $quote->commercial_departure_at;
        }

        return $quote->commercial_return_at;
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
