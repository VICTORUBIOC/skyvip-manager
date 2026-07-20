<?php

use App\Actions\Flights\AdministrativelyCloseFlight;
use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\OperationallyCloseFlight;
use App\Actions\Flights\RecordFlightParameters;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FlightStatusHistory;
use App\Models\FuelLocation;
use App\Models\Pilot;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use Database\Seeders\RolesAndPermissionsSeeder;

test('flight closure actions remain idempotent across operational and administrative closure', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$pilotUser, $operations, $flight] = closureRollbackReadyFlight();

    $operational = app(OperationallyCloseFlight::class)->handle($pilotUser, $flight, 'Cierre operacional.');
    $operationalAt = $operational->operationally_closed_at->toISOString();

    app(OperationallyCloseFlight::class)->handle($pilotUser, $operational->refresh(), 'Reintento operacional.');

    $administrative = app(AdministrativelyCloseFlight::class)->handle($operations, $operational->refresh(), 'Cierre administrativo.');
    $administrativeAt = $administrative->administratively_closed_at->toISOString();

    $again = app(AdministrativelyCloseFlight::class)->handle($operations, $administrative->refresh(), 'Reintento administrativo.');

    expect($again->status)->toBe(FlightStatus::Closed)
        ->and($again->operationally_closed_at->toISOString())->toBe($operationalAt)
        ->and($again->administratively_closed_at->toISOString())->toBe($administrativeAt)
        ->and($again->statusHistory)->toHaveCount(2);
});

test('operational closure rolls back when status history cannot be written', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$pilotUser, , $flight] = closureRollbackReadyFlight();

    FlightStatusHistory::creating(function (): void {
        throw new RuntimeException('Simulated status history failure.');
    });

    try {
        app(OperationallyCloseFlight::class)->handle($pilotUser, $flight, 'Debe revertirse.');
        $this->fail('Operational closure did not throw.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Simulated status history failure.');
    } finally {
        FlightStatusHistory::flushEventListeners();
    }

    $flight->refresh();

    expect($flight->status)->toBe(FlightStatus::PostFlight)
        ->and($flight->operationally_closed_at)->toBeNull()
        ->and($flight->statusHistory()->count())->toBe(0);
});

test('administrative closure rolls back when status history cannot be written', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$pilotUser, $operations, $flight] = closureRollbackReadyFlight();
    $operational = app(OperationallyCloseFlight::class)->handle($pilotUser, $flight, 'Cierre operacional.');

    FlightStatusHistory::creating(function (): void {
        throw new RuntimeException('Simulated status history failure.');
    });

    try {
        app(AdministrativelyCloseFlight::class)->handle($operations, $operational->refresh(), 'Debe revertirse.');
        $this->fail('Administrative closure did not throw.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Simulated status history failure.');
    } finally {
        FlightStatusHistory::flushEventListeners();
    }

    $operational->refresh();

    expect($operational->status)->toBe(FlightStatus::OperationallyClosed)
        ->and($operational->administratively_closed_at)->toBeNull()
        ->and($operational->statusHistory()->count())->toBe(1);
});

function closureRollbackReadyFlight(): array
{
    $pilotUser = User::factory()->create();
    $pilotUser->assignRole(RoleName::Pilot->value);
    $pilot = Pilot::factory()->create(['user_id' => $pilotUser->id]);

    $operations = User::factory()->create();
    $operations->assignRole(RoleName::Operations->value);

    $flight = Flight::factory()->create([
        'status' => FlightStatus::PostFlight,
        'pilot_id' => $pilot->id,
    ]);
    closureRollbackFuelLocation();

    app(RecordFlightParameters::class)->handle($pilotUser, $flight, new FlightParameterData(
        hobbsStart: '120.10',
        hobbsEnd: '121.20',
        flightStart: '80.00',
        flightEnd: '80.90',
        fuelBefore: '60.50',
        fuelAfter: '42.25',
    ));
    app(CalculateFlightParameters::class)->handle($pilotUser, $flight->refresh());
    completeDemoChecklistForFlight($pilotUser, $flight->refresh());

    return [$pilotUser, $operations, $flight->refresh()];
}

function closureRollbackFuelLocation(): FuelLocation
{
    $airport = Airport::query()->create([
        'code' => 'CRL'.fake()->unique()->numberBetween(100, 999),
        'name' => 'Aeropuerto demo rollback',
        'city' => 'Demo',
        'country' => 'Ecuador',
        'is_active' => true,
    ]);

    return FuelLocation::query()->create([
        'name' => 'Tanque rollback '.fake()->unique()->uuid(),
        'airport_id' => $airport->id,
        'is_active' => true,
    ]);
}
