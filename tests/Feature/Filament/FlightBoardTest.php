<?php

use App\Enums\Access\RoleName;
use App\Filament\Pages\FlightBoard;
use App\Filament\Pages\FlightDetail;
use App\Models\Aircraft;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\FlightType;
use App\Models\Pilot;
use App\Models\Route;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

test('flight board renders daily agenda for authorized users', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Operations->value);

    [$customer, $aircraft, $route, $flightType] = flightBoardFixture();

    Flight::factory()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'scheduled_departure_at' => '2026-08-15 14:00:00',
        'scheduled_arrival_at' => '2026-08-15 15:00:00',
    ]);

    Livewire::actingAs($user)
        ->test(FlightBoard::class)
        ->set('selectedDate', '2026-08-15')
        ->assertSee($aircraft->registration)
        ->assertSee($customer->name)
        ->assertSee($route->originAirport->icao_code)
        ->assertSee($route->destinationAirport->icao_code);
});

test('flight board can switch to weekly agenda', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Operations->value);

    [$customer, $aircraft, $route, $flightType] = flightBoardFixture();

    Flight::factory()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'scheduled_departure_at' => '2026-08-16 14:00:00',
        'scheduled_arrival_at' => '2026-08-16 15:00:00',
    ]);

    Livewire::actingAs($user)
        ->test(FlightBoard::class)
        ->set('selectedDate', '2026-08-15')
        ->call('setViewMode', 'week')
        ->assertSet('viewMode', 'week')
        ->assertSee($aircraft->registration);
});

test('flight detail renders integral operational data', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Operations->value);

    [$customer, $aircraft, $route, $flightType] = flightBoardFixture();

    $flight = Flight::factory()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'scheduled_departure_at' => '2026-08-15 14:00:00',
        'scheduled_arrival_at' => '2026-08-15 15:00:00',
    ]);

    $this->actingAs($user)
        ->get(FlightDetail::getUrl(['record' => $flight->id], panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee($aircraft->registration)
        ->assertSee($customer->name)
        ->assertSee($route->name)
        ->assertSee('Parámetros')
        ->assertSee('Checklist')
        ->assertSee('Historial');
});

test('pilot only sees assigned flights in agenda and detail', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Pilot->value);
    $pilot = Pilot::factory()->create(['user_id' => $user->id]);

    [$customer, $aircraft, $route, $flightType] = flightBoardFixture();

    $assigned = Flight::factory()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'pilot_id' => $pilot->id,
        'scheduled_departure_at' => '2026-08-15 14:00:00',
        'scheduled_arrival_at' => '2026-08-15 15:00:00',
    ]);

    $otherAircraft = Aircraft::factory()->create(['registration' => 'HC-NOT']);
    $other = Flight::factory()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => $otherAircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'scheduled_departure_at' => '2026-08-15 16:00:00',
        'scheduled_arrival_at' => '2026-08-15 17:00:00',
    ]);

    Livewire::actingAs($user)
        ->test(FlightBoard::class)
        ->set('selectedDate', '2026-08-15')
        ->assertSee($aircraft->registration)
        ->assertDontSee($otherAircraft->registration);

    $this->actingAs($user)
        ->get(FlightDetail::getUrl(['record' => $assigned->id], panel: 'admin', isAbsolute: false))
        ->assertOk();

    $this->actingAs($user)
        ->get(FlightDetail::getUrl(['record' => $other->id], panel: 'admin', isAbsolute: false))
        ->assertForbidden();
});

/**
 * @return array{0: Customer, 1: Aircraft, 2: Route, 3: FlightType}
 */
function flightBoardFixture(): array
{
    return [
        Customer::factory()->create(),
        Aircraft::factory()->create(),
        Route::factory()->create(),
        FlightType::factory()->create(),
    ];
}
