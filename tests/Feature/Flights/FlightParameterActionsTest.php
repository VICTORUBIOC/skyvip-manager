<?php

use App\Actions\Flights\RecordFlightParameters;
use App\Enums\Access\RoleName;
use App\Models\Flight;
use App\Models\Pilot;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;

test('authorized users can record actual flight parameters without derived calculations', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);
    $flight = Flight::factory()->create();

    $recorded = app(RecordFlightParameters::class)->handle($actor, $flight, new FlightParameterData(
        actualDepartureAt: CarbonImmutable::parse('2026-08-15 14:05:00'),
        actualArrivalAt: CarbonImmutable::parse('2026-08-15 15:02:00'),
        hobbsStart: '120.10',
        hobbsEnd: '121.20',
        flightStart: '80.00',
        flightEnd: '80.90',
        fuelBefore: '60.50',
        fuelAfter: '42.25',
        notes: 'Parametros reales demo.',
    ));

    expect($recorded->actual_departure_at)->not->toBeNull()
        ->and($recorded->actual_arrival_at)->not->toBeNull()
        ->and($recorded->parameters->hobbs_start)->toBe('120.10')
        ->and($recorded->parameters->hobbs_end)->toBe('121.20')
        ->and($recorded->parameters->flight_start)->toBe('80.00')
        ->and($recorded->parameters->flight_end)->toBe('80.90')
        ->and($recorded->parameters->fuel_before)->toBe('60.50')
        ->and($recorded->parameters->fuel_after)->toBe('42.25')
        ->and($recorded->parameters->flight_minutes)->toBeNull()
        ->and($recorded->parameters->hobbs_minutes)->toBeNull();

    app(RecordFlightParameters::class)->handle($actor, $flight->refresh(), new FlightParameterData(
        hobbsStart: '120.10',
        hobbsEnd: '121.30',
        flightStart: '80.00',
        flightEnd: '81.00',
        fuelBefore: '60.50',
        fuelAfter: '40.00',
        notes: 'Parametros reales demo actualizados.',
    ));

    expect($flight->parameters()->count())->toBe(1)
        ->and($flight->parameters()->first()->hobbs_end)->toBe('121.30')
        ->and($flight->parameters()->first()->notes)->toBe('Parametros reales demo actualizados.');
});

test('flight parameter recording rejects reversed counters and chronology', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    app(RecordFlightParameters::class)->handle($actor, Flight::factory()->create(), new FlightParameterData(
        actualDepartureAt: CarbonImmutable::parse('2026-08-15 15:00:00'),
        actualArrivalAt: CarbonImmutable::parse('2026-08-15 14:00:00'),
    ));
})->throws(InvalidArgumentException::class, 'Actual arrival cannot be before actual departure.');

test('flight parameter recording rejects reversed hobbs counters', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    app(RecordFlightParameters::class)->handle($actor, Flight::factory()->create(), new FlightParameterData(
        hobbsStart: '20.50',
        hobbsEnd: '20.49',
    ));
})->throws(InvalidArgumentException::class, 'Hobbs end cannot be lower than Hobbs start.');

test('pilot can record parameters only for assigned flights', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Pilot->value);
    $pilot = Pilot::factory()->create(['user_id' => $user->id]);

    $assignedFlight = Flight::factory()->create(['pilot_id' => $pilot->id]);
    $otherFlight = Flight::factory()->create();

    app(RecordFlightParameters::class)->handle($user, $assignedFlight, new FlightParameterData(
        hobbsStart: '10.00',
        hobbsEnd: '10.20',
        flightStart: '7.00',
        flightEnd: '7.20',
    ));

    expect($assignedFlight->parameters()->exists())->toBeTrue();

    app(RecordFlightParameters::class)->handle($user, $otherFlight, new FlightParameterData(
        hobbsStart: '10.00',
        hobbsEnd: '10.20',
    ));
})->throws(AuthorizationException::class);
