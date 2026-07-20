<?php

namespace App\Actions\Flights;

use App\Actions\Finance\CalculateDirectFlightMargin;
use App\Actions\Finance\RecordDirectFlightCosts;
use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\User;
use App\Services\Scheduling\FlightTransitionRequirements;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class AdministrativelyCloseFlight
{
    public function __construct(
        private readonly RecordDirectFlightCosts $recordDirectFlightCosts,
        private readonly CalculateDirectFlightMargin $calculateDirectFlightMargin,
        private readonly FlightTransitionRequirements $requirements,
    ) {}

    public function handle(User $actor, Flight $flight, ?string $notes = null): Flight
    {
        Gate::forUser($actor)->authorize('administrativelyClose', $flight);

        $flight->loadMissing(['statusHistory']);

        if ($flight->status === FlightStatus::Closed) {
            return $flight->refresh()->load(['statusHistory']);
        }

        if ($flight->status !== FlightStatus::OperationallyClosed) {
            throw new InvalidArgumentException('Only operationally closed flights can be administratively closed.');
        }

        $missing = $this->requirements->missingMessages($flight, FlightStatus::Closed);

        if ($missing !== []) {
            throw new InvalidArgumentException(implode(' ', $missing));
        }

        return DB::transaction(function () use ($actor, $flight, $notes): Flight {
            $fromStatus = $flight->status;

            $flight->forceFill([
                'status' => FlightStatus::Closed,
                'administratively_closed_at' => now(),
            ])->save();

            $flight->statusHistory()->create([
                'from_status' => $fromStatus,
                'to_status' => FlightStatus::Closed,
                'changed_by_user_id' => $actor->id,
                'notes' => $notes,
            ]);

            $this->recordDirectFlightCosts->handle($flight->refresh());
            $this->calculateDirectFlightMargin->handle($flight->refresh());

            return $flight->refresh()->load(['statusHistory']);
        });
    }
}
