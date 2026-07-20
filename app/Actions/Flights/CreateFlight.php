<?php

namespace App\Actions\Flights;

use App\Actions\Alerts\EvaluateFlightAlertsAction;
use App\Actions\Checklists\GenerateFlightChecklist;
use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\User;
use App\Services\Scheduling\FlightConflictDetector;
use App\Services\Scheduling\FlightDateTimeConverter;
use App\ValueObjects\Flights\FlightData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateFlight
{
    public function __construct(
        private readonly FlightConflictDetector $conflicts,
        private readonly GenerateFlightChecklist $generateFlightChecklist,
        private readonly EvaluateFlightAlertsAction $evaluateFlightAlerts,
    ) {}

    public function handle(User $actor, FlightData $data): Flight
    {
        Gate::forUser($actor)->authorize('create', Flight::class);
        $this->conflicts->assertNoConflicts($data);

        return DB::transaction(function () use ($data): Flight {
            $this->conflicts->assertNoConflicts($data, lockForUpdate: true);

            $flight = Flight::query()->create([
                'quote_id' => $data->quoteId,
                'customer_id' => $data->customerId,
                'student_id' => $data->studentId,
                'aircraft_id' => $data->aircraftId,
                'route_id' => $data->routeId,
                'flight_type_id' => $data->flightTypeId,
                'pilot_id' => $data->pilotId,
                'instructor_id' => $data->instructorId,
                'status' => FlightStatus::Scheduled,
                'scheduled_departure_at' => $this->utc($data->scheduledDepartureAt),
                'scheduled_arrival_at' => $data->scheduledArrivalAt === null ? null : $this->utc($data->scheduledArrivalAt),
                'passenger_count' => $data->passengerCount,
                'dispatch_notes' => $data->dispatchNotes,
            ]);

            $this->generateFlightChecklist->handle($flight);
            $this->evaluateFlightAlerts->handle($flight->refresh());

            return $flight->refresh()->load(['checklists.items']);
        });
    }

    private function utc($date): CarbonImmutable
    {
        return app(FlightDateTimeConverter::class)->toUtc($date);
    }
}
