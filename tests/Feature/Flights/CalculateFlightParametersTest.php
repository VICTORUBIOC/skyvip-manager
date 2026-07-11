<?php

use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\RecordFlightParameters;
use App\Enums\Access\RoleName;
use App\Models\Flight;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Config;

test('flight parameters calculate hobbs minutes flight minutes and fuel consumed', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight] = calculableFlightParameters(new FlightParameterData(
        hobbsStart: '120.10',
        hobbsEnd: '121.20',
        flightStart: '80.00',
        flightEnd: '80.90',
        fuelBefore: '60.50',
        fuelAfter: '42.25',
    ));

    $calculated = app(CalculateFlightParameters::class)->handle($actor, $flight);

    expect($calculated->parameters->hobbs_minutes)->toBe(66)
        ->and($calculated->parameters->flight_minutes)->toBe(54)
        ->and($calculated->parameters->fuel_consumed)->toBe('18.25');

    $again = app(CalculateFlightParameters::class)->handle($actor, $calculated);

    expect($again->parameters->hobbs_minutes)->toBe(66)
        ->and($again->parameters->flight_minutes)->toBe(54)
        ->and($again->parameters->fuel_consumed)->toBe('18.25');
});

test('flight parameter minute rounding is provisional and configurable', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Config::set('skyvip.flight_parameters.counter_minute_rounding', 'ceil');

    [$actor, $flight] = calculableFlightParameters(new FlightParameterData(
        hobbsStart: '10.00',
        hobbsEnd: '10.01',
        flightStart: '7.00',
        flightEnd: '7.01',
        fuelBefore: '20.00',
        fuelAfter: '20.00',
    ));

    $calculated = app(CalculateFlightParameters::class)->handle($actor, $flight);

    expect($calculated->parameters->hobbs_minutes)->toBe(1)
        ->and($calculated->parameters->flight_minutes)->toBe(1)
        ->and($calculated->parameters->fuel_consumed)->toBe('0.00');
});

test('flight parameter calculation requires recorded parameters', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    app(CalculateFlightParameters::class)->handle($actor, Flight::factory()->create());
})->throws(InvalidArgumentException::class, 'Flight parameters must be recorded before calculation.');

test('flight parameter calculation rejects impossible fuel consumption', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight] = calculableFlightParameters(new FlightParameterData(
        hobbsStart: '10.00',
        hobbsEnd: '10.10',
        flightStart: '7.00',
        flightEnd: '7.10',
        fuelBefore: '20.00',
        fuelAfter: '20.01',
    ));

    app(CalculateFlightParameters::class)->handle($actor, $flight);
})->throws(InvalidArgumentException::class, 'Fuel after cannot be greater than fuel before.');

function calculableFlightParameters(FlightParameterData $data): array
{
    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);
    $flight = Flight::factory()->create();

    app(RecordFlightParameters::class)->handle($actor, $flight, $data);

    return [$actor, $flight->refresh()];
}
