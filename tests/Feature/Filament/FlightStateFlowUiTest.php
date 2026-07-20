<?php

use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\RecordFlightParameters;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\FlightDetail;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FuelLocation;
use App\Models\Pilot;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

test('scheduled flight with completed operational data advances in order from Filament', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $operations = User::factory()->create();
    $operations->assignRole(RoleName::Operations->value);

    $pilotUser = User::factory()->create();
    $pilotUser->assignRole(RoleName::Pilot->value);
    $pilot = Pilot::factory()->create(['user_id' => $pilotUser->id]);

    $flight = Flight::factory()->create([
        'status' => FlightStatus::Scheduled,
        'pilot_id' => $pilot->id,
        'scheduled_departure_at' => CarbonImmutable::parse('2026-08-12 14:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-08-12 15:00:00', 'UTC'),
    ]);

    stateFlowFuelLocation();

    app(RecordFlightParameters::class)->handle($pilotUser, $flight, new FlightParameterData(
        actualDepartureAt: CarbonImmutable::parse('2026-08-12 14:05:00', 'UTC'),
        actualArrivalAt: CarbonImmutable::parse('2026-08-12 15:02:00', 'UTC'),
        hobbsStart: '120.10',
        hobbsEnd: '121.20',
        flightStart: '80.00',
        flightEnd: '80.90',
        fuelBefore: '60.50',
        fuelAfter: '42.25',
    ));
    app(CalculateFlightParameters::class)->handle($pilotUser, $flight->refresh());
    completeDemoChecklistForFlight($pilotUser, $flight->refresh());

    Livewire::actingAs($operations)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->call('advanceFlight')
        ->assertHasNoErrors()
        ->assertSee(FlightStatus::PreFlight->label());
    expect($flight->refresh()->status)->toBe(FlightStatus::PreFlight);

    Livewire::actingAs($operations)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->call('advanceFlight')
        ->assertHasNoErrors()
        ->assertSee(FlightStatus::Authorized->label());
    expect($flight->refresh()->status)->toBe(FlightStatus::Authorized);

    Livewire::actingAs($pilotUser)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->call('advanceFlight')
        ->assertHasNoErrors()
        ->assertSee(FlightStatus::InFlight->label());
    expect($flight->refresh()->status)->toBe(FlightStatus::InFlight);

    Livewire::actingAs($pilotUser)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->call('advanceFlight')
        ->assertHasNoErrors()
        ->assertSee(FlightStatus::Landed->label());
    expect($flight->refresh()->status)->toBe(FlightStatus::Landed);

    Livewire::actingAs($operations)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->call('advanceFlight')
        ->assertHasNoErrors()
        ->assertSee(FlightStatus::PostFlight->label());
    expect($flight->refresh()->status)->toBe(FlightStatus::PostFlight);

    Livewire::actingAs($pilotUser)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->call('advanceFlight')
        ->assertHasNoErrors()
        ->assertSee(FlightStatus::OperationallyClosed->label());
    expect($flight->refresh()->status)->toBe(FlightStatus::OperationallyClosed);

    Livewire::actingAs($operations)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->call('advanceFlight')
        ->assertHasNoErrors()
        ->assertSee(FlightStatus::Closed->label());
    expect($flight->refresh()->status)->toBe(FlightStatus::Closed);
    expect($flight->statusHistory()->count())->toBe(7);
});

function stateFlowFuelLocation(): FuelLocation
{
    $airport = Airport::query()->create([
        'code' => 'SFL'.fake()->unique()->numberBetween(100, 999),
        'name' => 'Aeropuerto demo flujo estados',
        'city' => 'Demo',
        'country' => 'Ecuador',
        'is_active' => true,
    ]);

    return FuelLocation::query()->create([
        'name' => 'Tanque flujo estados '.fake()->unique()->uuid(),
        'airport_id' => $airport->id,
        'is_active' => true,
    ]);
}
