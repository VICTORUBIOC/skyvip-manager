<?php

use App\Actions\Flights\CreateFlight;
use App\Enums\Access\RoleName;
use App\Exceptions\FlightConflictException;
use App\Models\Aircraft;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\FlightType;
use App\Models\Pilot;
use App\Models\Route;
use App\Models\User;
use App\ValueObjects\Flights\FlightData;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;

test('aircraft cannot be assigned to overlapping flights', function () {
    [$actor, $customer, $aircraft, $route, $flightType] = flightConflictFixture();

    Flight::factory()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'scheduled_departure_at' => '2026-08-12 14:00:00',
        'scheduled_arrival_at' => '2026-08-12 15:00:00',
    ]);

    app(CreateFlight::class)->handle($actor, new FlightData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        flightTypeId: $flightType->id,
        scheduledDepartureAt: CarbonImmutable::parse('2026-08-12 09:30:00', 'America/Guayaquil'),
        scheduledArrivalAt: CarbonImmutable::parse('2026-08-12 10:30:00', 'America/Guayaquil'),
        routeId: $route->id,
    ));
})->throws(FlightConflictException::class, 'Aircraft is already assigned to overlapping flight');

test('pilot cannot be assigned to overlapping flights', function () {
    [$actor, $customer, $aircraft, $route, $flightType] = flightConflictFixture();
    $pilot = Pilot::factory()->create();

    Flight::factory()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => Aircraft::factory()->create()->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'pilot_id' => $pilot->id,
        'scheduled_departure_at' => '2026-08-12 14:00:00',
        'scheduled_arrival_at' => '2026-08-12 15:00:00',
    ]);

    app(CreateFlight::class)->handle($actor, new FlightData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        flightTypeId: $flightType->id,
        scheduledDepartureAt: CarbonImmutable::parse('2026-08-12 09:30:00', 'America/Guayaquil'),
        scheduledArrivalAt: CarbonImmutable::parse('2026-08-12 10:30:00', 'America/Guayaquil'),
        routeId: $route->id,
        pilotId: $pilot->id,
    ));
})->throws(FlightConflictException::class, 'Pilot is already assigned to overlapping flight');

test('instructor cannot be assigned to overlapping flights', function () {
    [$actor, $customer, $aircraft, $route, $flightType] = flightConflictFixture();
    $instructor = Pilot::factory()->create();

    Flight::factory()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => Aircraft::factory()->create()->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'instructor_id' => $instructor->id,
        'scheduled_departure_at' => '2026-08-12 14:00:00',
        'scheduled_arrival_at' => '2026-08-12 15:00:00',
    ]);

    app(CreateFlight::class)->handle($actor, new FlightData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        flightTypeId: $flightType->id,
        scheduledDepartureAt: CarbonImmutable::parse('2026-08-12 09:30:00', 'America/Guayaquil'),
        scheduledArrivalAt: CarbonImmutable::parse('2026-08-12 10:30:00', 'America/Guayaquil'),
        routeId: $route->id,
        instructorId: $instructor->id,
    ));
})->throws(FlightConflictException::class, 'Instructor is already assigned to overlapping flight');

/**
 * @return array{0: User, 1: Customer, 2: Aircraft, 3: Route, 4: FlightType}
 */
function flightConflictFixture(): array
{
    test()->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    return [
        $actor,
        Customer::factory()->create(),
        Aircraft::factory()->create(),
        Route::factory()->create(),
        FlightType::factory()->create(),
    ];
}
