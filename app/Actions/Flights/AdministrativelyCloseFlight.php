<?php

namespace App\Actions\Flights;

use App\Actions\Finance\CalculateDirectFlightMargin;
use App\Actions\Finance\RecordDirectFlightCosts;
use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class AdministrativelyCloseFlight
{
    public function __construct(
        private readonly RecordDirectFlightCosts $recordDirectFlightCosts,
        private readonly CalculateDirectFlightMargin $calculateDirectFlightMargin,
    ) {}

    public function handle(User $actor, Flight $flight, ?string $notes = null): Flight
    {
        Gate::forUser($actor)->authorize('administrativelyClose', $flight);

        $flight->loadMissing(['statusHistory']);

        if ($flight->status === FlightStatus::AdministrativelyClosed) {
            return $flight->refresh()->load(['statusHistory']);
        }

        if ($flight->status !== FlightStatus::OperationallyClosed) {
            throw new InvalidArgumentException('Only operationally closed flights can be administratively closed.');
        }

        return DB::transaction(function () use ($actor, $flight, $notes): Flight {
            $fromStatus = $flight->status;

            $flight->forceFill([
                'status' => FlightStatus::AdministrativelyClosed,
                'administratively_closed_at' => now(),
            ])->save();

            $flight->statusHistory()->create([
                'from_status' => $fromStatus,
                'to_status' => FlightStatus::AdministrativelyClosed,
                'changed_by_user_id' => $actor->id,
                'notes' => $notes,
            ]);

            $this->recordDirectFlightCosts->handle($flight->refresh());
            $this->calculateDirectFlightMargin->handle($flight->refresh());

            return $flight->refresh()->load(['statusHistory']);
        });
    }
}
