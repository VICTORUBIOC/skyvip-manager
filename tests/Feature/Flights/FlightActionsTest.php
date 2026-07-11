<?php

use App\Actions\Flights\CreateFlight;
use App\Actions\Flights\UpdateFlight;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Models\Aircraft;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\FlightType;
use App\Models\Route;
use App\Models\User;
use App\ValueObjects\Flights\FlightData;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;

test('authorized users can create scheduled flights', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    [$customer, $aircraft, $route, $flightType] = flightActionFixture();

    $flight = app(CreateFlight::class)->handle($actor, new FlightData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        flightTypeId: $flightType->id,
        scheduledDepartureAt: CarbonImmutable::parse('2026-08-10 09:00:00', 'America/Guayaquil'),
        scheduledArrivalAt: CarbonImmutable::parse('2026-08-10 10:15:00', 'America/Guayaquil'),
        routeId: $route->id,
        passengerCount: 3,
        dispatchNotes: 'Vuelo demo programado.',
    ));

    expect($flight->status)->toBe(FlightStatus::Scheduled);
    expect($flight->customer_id)->toBe($customer->id);
    expect($flight->aircraft_id)->toBe($aircraft->id);
    expect($flight->route_id)->toBe($route->id);
    expect($flight->passenger_count)->toBe(3);
});

test('authorized users can update scheduled flights', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    [$customer, $aircraft, $route, $flightType] = flightActionFixture();

    $flight = Flight::factory()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'status' => FlightStatus::Scheduled,
    ]);

    $updated = app(UpdateFlight::class)->handle($actor, $flight, new FlightData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        flightTypeId: $flightType->id,
        scheduledDepartureAt: CarbonImmutable::parse('2026-08-11 11:00:00', 'America/Guayaquil'),
        routeId: $route->id,
        passengerCount: 1,
        dispatchNotes: 'Vuelo demo actualizado.',
    ));

    expect($updated->scheduled_departure_at->toDateTimeString())->toBe('2026-08-11 16:00:00');
    expect($updated->passenger_count)->toBe(1);
    expect($updated->dispatch_notes)->toBe('Vuelo demo actualizado.');
});

test('non scheduled flights cannot be edited by flight update action', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    [$customer, $aircraft, $route, $flightType] = flightActionFixture();

    $flight = Flight::factory()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'status' => FlightStatus::InProgress,
    ]);

    app(UpdateFlight::class)->handle($actor, $flight, new FlightData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        flightTypeId: $flightType->id,
        scheduledDepartureAt: CarbonImmutable::parse('2026-08-11 11:00:00', 'America/Guayaquil'),
    ));
})->throws(AuthorizationException::class);

/**
 * @return array{0: Customer, 1: Aircraft, 2: Route, 3: FlightType}
 */
function flightActionFixture(): array
{
    return [
        Customer::factory()->create(),
        Aircraft::factory()->create(),
        Route::factory()->create(),
        FlightType::factory()->create(),
    ];
}
