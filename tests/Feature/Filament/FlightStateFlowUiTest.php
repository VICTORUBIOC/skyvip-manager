<?php

use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\RecordFlightParameters;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\FlightDetail;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FlightParameter;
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

test('flight detail shows only initial parameters before starting flight', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $pilotUser = User::factory()->create();
    $pilotUser->assignRole(RoleName::Pilot->value);
    $pilot = Pilot::factory()->create(['user_id' => $pilotUser->id]);

    $flight = Flight::factory()->create([
        'status' => FlightStatus::Authorized,
        'pilot_id' => $pilot->id,
        'scheduled_departure_at' => CarbonImmutable::parse('2026-08-12 14:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-08-12 15:00:00', 'UTC'),
    ]);

    Livewire::actingAs($pilotUser)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->assertSee('Registrar salida e iniciales')
        ->assertSee('Salida Real')
        ->assertSee('Hobbs Inicial')
        ->assertSee('Flight Inicial')
        ->assertSee('Combustible Antes')
        ->assertDontSee('Llegada Real')
        ->assertDontSee('Hobbs Final')
        ->assertDontSee('Combustible Después')
        ->assertSee('href="#registrar-parametros"', false)
        ->set('actualDepartureAt', '2026-08-12T09:05')
        ->set('hobbsStart', '120.10')
        ->set('flightStart', '80.00')
        ->set('fuelBefore', '60.50')
        ->call('recordParameters')
        ->assertHasNoErrors();

    $flight->refresh()->load('parameters');

    expect($flight->actual_departure_at)->not->toBeNull()
        ->and($flight->actual_arrival_at)->toBeNull()
        ->and($flight->parameters->hobbs_start)->toBe('120.10')
        ->and($flight->parameters->hobbs_end)->toBeNull()
        ->and($flight->parameters->fuel_before)->toBe('60.50')
        ->and($flight->parameters->fuel_after)->toBeNull();
});

test('flight detail shows final parameters after the flight is in progress', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $pilotUser = User::factory()->create();
    $pilotUser->assignRole(RoleName::Pilot->value);
    $pilot = Pilot::factory()->create(['user_id' => $pilotUser->id]);

    $flight = Flight::factory()->create([
        'status' => FlightStatus::InFlight,
        'pilot_id' => $pilot->id,
        'actual_departure_at' => CarbonImmutable::parse('2026-08-12 14:05:00', 'UTC'),
        'scheduled_departure_at' => CarbonImmutable::parse('2026-08-12 14:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-08-12 15:00:00', 'UTC'),
    ]);

    FlightParameter::query()->create([
        'flight_id' => $flight->id,
        'hobbs_start' => '120.10',
        'flight_start' => '80.00',
        'fuel_before' => '60.50',
    ]);

    Livewire::actingAs($pilotUser)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->assertSee('Registrar aterrizaje y finales')
        ->assertSee('Llegada Real')
        ->assertSee('Hobbs Final')
        ->assertSee('Flight Final')
        ->assertSee('Combustible Después')
        ->assertSee('Novedades')
        ->assertDontSee('Hobbs Inicial')
        ->set('actualArrivalAt', '2026-08-12T15:02')
        ->set('hobbsEnd', '121.20')
        ->set('flightEnd', '80.90')
        ->set('fuelAfter', '42.25')
        ->set('parameterNotes', 'Sin novedades operativas.')
        ->call('recordParameters')
        ->assertHasNoErrors();

    $flight->refresh()->load('parameters');

    expect($flight->actual_arrival_at)->not->toBeNull()
        ->and($flight->parameters->hobbs_end)->toBe('121.20')
        ->and($flight->parameters->flight_end)->toBe('80.90')
        ->and($flight->parameters->fuel_after)->toBe('42.25')
        ->and($flight->parameters->fuel_consumed)->toBe('18.25')
        ->and($flight->parameters->notes)->toBe('Sin novedades operativas.');
});

test('flight flow pending requirements link to their operational sections', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $operations = User::factory()->create();
    $operations->assignRole(RoleName::Operations->value);

    $flight = Flight::factory()->create(['status' => FlightStatus::PendingAssignment]);

    Livewire::actingAs($operations)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->assertSee('href="#programacion-tripulacion"', false);

    $pilotUser = User::factory()->create();
    $pilotUser->assignRole(RoleName::Pilot->value);
    $pilot = Pilot::factory()->create(['user_id' => $pilotUser->id]);

    $authorized = Flight::factory()->create([
        'status' => FlightStatus::Authorized,
        'pilot_id' => $pilot->id,
    ]);

    Livewire::actingAs($pilotUser)
        ->test(FlightDetail::class, ['record' => $authorized->id])
        ->assertSee('href="#registrar-parametros"', false)
        ->assertSee('href="#checklist"', false);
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
