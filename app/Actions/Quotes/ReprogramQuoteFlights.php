<?php

namespace App\Actions\Quotes;

use App\Enums\Quotes\QuoteStatus;
use App\Exceptions\FlightConflictException;
use App\Models\Flight;
use App\Models\Quote;
use App\Models\QuoteReschedule;
use App\Models\User;
use App\Services\Scheduling\FlightConflictDetector;
use App\Services\Scheduling\FlightDateTimeConverter;
use App\ValueObjects\Flights\FlightData;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class ReprogramQuoteFlights
{
    public function __construct(private readonly FlightConflictDetector $conflicts) {}

    public function handle(
        User $actor,
        Quote $quote,
        CarbonInterface $departureAt,
        ?CarbonInterface $returnAt,
        string $reason,
        ?string $notes = null,
    ): QuoteReschedule {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('Ingresa el motivo de reprogramación.');
        }

        if ($quote->is_round_trip && $returnAt === null) {
            throw new InvalidArgumentException('Ingresa la fecha y hora de regreso.');
        }

        if ($returnAt !== null && CarbonImmutable::instance($returnAt)->lessThanOrEqualTo($departureAt)) {
            throw new InvalidArgumentException('La fecha y hora de regreso debe ser posterior a la salida.');
        }

        return DB::transaction(function () use ($actor, $quote, $departureAt, $returnAt, $reason, $notes): QuoteReschedule {
            /** @var Quote $lockedQuote */
            $lockedQuote = Quote::query()
                ->with(['flights.route', 'reschedules'])
                ->whereKey($quote->id)
                ->lockForUpdate()
                ->firstOrFail();

            $flights = $lockedQuote->flights->sortBy('leg_number')->values();

            if ($lockedQuote->status !== QuoteStatus::Converted) {
                throw new InvalidArgumentException('Solo se pueden reprogramar cotizaciones convertidas.');
            }

            if ($flights->isEmpty()) {
                throw new InvalidArgumentException('La cotización no tiene vuelos asociados para reprogramar.');
            }

            foreach ($flights as $flight) {
                if (! Gate::forUser($actor)->allows('update', $flight)) {
                    throw new InvalidArgumentException('Solo se pueden reprogramar vuelos pendientes, programados o ya marcados como reprogramados.');
                }
            }

            $previousSchedule = $this->scheduleSnapshot($lockedQuote, $flights);
            $updates = $this->flightUpdates($lockedQuote, $flights, $departureAt, $returnAt);
            $excludedFlightIds = $flights->pluck('id')->all();

            foreach ($updates as $update) {
                $this->conflicts->assertNoConflictsExcluding($update['data'], $excludedFlightIds, lockForUpdate: true);
            }

            $this->assertNoInternalConflicts($updates);

            $lockedQuote->forceFill([
                'commercial_departure_at' => $this->utc($departureAt),
                'commercial_return_at' => $lockedQuote->is_round_trip ? ($returnAt === null ? null : $this->utc($returnAt)) : null,
            ])->save();

            foreach ($updates as $update) {
                /** @var Flight $flight */
                $flight = $update['flight'];
                /** @var FlightData $data */
                $data = $update['data'];

                $flight->forceFill([
                    'scheduled_departure_at' => $this->utc($data->scheduledDepartureAt),
                    'scheduled_arrival_at' => $data->scheduledArrivalAt === null ? null : $this->utc($data->scheduledArrivalAt),
                ])->save();
            }

            $lockedQuote->load(['flights.route']);
            $newSchedule = $this->scheduleSnapshot($lockedQuote, $lockedQuote->flights->sortBy('leg_number')->values());

            return QuoteReschedule::query()->create([
                'quote_id' => $lockedQuote->id,
                'changed_by_user_id' => $actor->id,
                'previous_schedule' => $previousSchedule,
                'new_schedule' => $newSchedule,
                'reason' => $reason,
                'notes' => filled($notes) ? trim((string) $notes) : null,
                'rescheduled_at' => now(),
            ])->refresh()->load('changedByUser');
        });
    }

    /**
     * @param  Collection<int, Flight>  $flights
     * @return list<array{flight: Flight, data: FlightData}>
     */
    private function flightUpdates(Quote $quote, Collection $flights, CarbonInterface $departureAt, ?CarbonInterface $returnAt): array
    {
        return $flights
            ->map(function (Flight $flight) use ($quote, $departureAt, $returnAt): array {
                $scheduledDepartureAt = match ((int) $flight->leg_number) {
                    1 => $departureAt,
                    2 => $quote->is_round_trip && $returnAt !== null ? $returnAt : $flight->scheduled_departure_at,
                    default => $flight->scheduled_departure_at,
                };

                if ($scheduledDepartureAt === null) {
                    throw new InvalidArgumentException("El tramo {$flight->leg_number} no tiene salida programada.");
                }

                return [
                    'flight' => $flight,
                    'data' => new FlightData(
                        customerId: $flight->customer_id,
                        aircraftId: $flight->aircraft_id,
                        flightTypeId: $flight->flight_type_id,
                        scheduledDepartureAt: $scheduledDepartureAt,
                        scheduledArrivalAt: $this->arrivalWithExistingDuration($flight, $scheduledDepartureAt),
                        quoteId: $flight->quote_id,
                        studentId: $flight->student_id,
                        routeId: $flight->route_id,
                        pilotId: $flight->pilot_id,
                        instructorId: $flight->instructor_id,
                        passengerCount: $flight->passenger_count,
                        dispatchNotes: $flight->dispatch_notes,
                    ),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  list<array{flight: Flight, data: FlightData}>  $updates
     */
    private function assertNoInternalConflicts(array $updates): void
    {
        foreach ($updates as $leftIndex => $left) {
            foreach (array_slice($updates, $leftIndex + 1) as $right) {
                if (! $this->overlaps($left['data'], $right['data'])) {
                    continue;
                }

                if ($left['data']->aircraftId === $right['data']->aircraftId) {
                    throw FlightConflictException::aircraft($right['flight']->id);
                }

                if ($left['data']->pilotId !== null && $left['data']->pilotId === $right['data']->pilotId) {
                    throw FlightConflictException::pilot($right['flight']->id);
                }

                if ($left['data']->instructorId !== null && $left['data']->instructorId === $right['data']->instructorId) {
                    throw FlightConflictException::instructor($right['flight']->id);
                }
            }
        }
    }

    private function overlaps(FlightData $left, FlightData $right): bool
    {
        $leftStart = CarbonImmutable::instance($left->scheduledDepartureAt)->utc();
        $leftEnd = CarbonImmutable::instance($left->scheduledArrivalAt ?? $left->scheduledDepartureAt)->utc();
        $rightStart = CarbonImmutable::instance($right->scheduledDepartureAt)->utc();
        $rightEnd = CarbonImmutable::instance($right->scheduledArrivalAt ?? $right->scheduledDepartureAt)->utc();

        return $leftStart->lessThan($rightEnd) && $rightStart->lessThan($leftEnd);
    }

    private function arrivalWithExistingDuration(Flight $flight, CarbonInterface $scheduledDepartureAt): ?CarbonImmutable
    {
        if ($flight->scheduled_departure_at === null || $flight->scheduled_arrival_at === null) {
            return null;
        }

        return CarbonImmutable::instance($scheduledDepartureAt)
            ->addSeconds($flight->scheduled_departure_at->diffInSeconds($flight->scheduled_arrival_at));
    }

    /**
     * @param  Collection<int, Flight>  $flights
     * @return array<string, mixed>
     */
    private function scheduleSnapshot(Quote $quote, Collection $flights): array
    {
        $dates = app(FlightDateTimeConverter::class);

        return [
            'datetime_version' => 2,
            'quote' => [
                'commercial_departure_at' => $dates->rawUtcAttributeToIso($quote, 'commercial_departure_at'),
                'commercial_return_at' => $dates->rawUtcAttributeToIso($quote, 'commercial_return_at'),
            ],
            'flights' => $flights->map(fn (Flight $flight): array => [
                'flight_id' => $flight->id,
                'leg_number' => $flight->leg_number,
                'route_id' => $flight->route_id,
                'route_name' => $flight->route?->name,
                'scheduled_departure_at' => $dates->rawUtcAttributeToIso($flight, 'scheduled_departure_at'),
                'scheduled_arrival_at' => $dates->rawUtcAttributeToIso($flight, 'scheduled_arrival_at'),
            ])->values()->all(),
        ];
    }

    private function utc($date): CarbonImmutable
    {
        return app(FlightDateTimeConverter::class)->toUtc($date);
    }
}
