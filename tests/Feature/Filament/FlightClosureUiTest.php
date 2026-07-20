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
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

test('flight detail renders closure summary and executes confirmed closures', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$pilotUser, $operations, $flight] = closureUiReadyFlight();

    $this->actingAs($pilotUser)
        ->get(FlightDetail::getUrl(['record' => $flight->id], panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Cierre')
        ->assertSee('Calculados')
        ->assertSee('Cierre operacional')
        ->assertSee('Cerrar operación y generar derivados')
        ->assertSee('66')
        ->assertSee('54')
        ->assertSee('18.25');

    Livewire::actingAs($pilotUser)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->call('closeOperationally')
        ->assertSee(FlightStatus::OperationallyClosed->label());

    expect($flight->refresh()->status)->toBe(FlightStatus::OperationallyClosed);

    Livewire::actingAs($operations)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->assertSee('Cerrar administración y finanzas')
        ->call('closeAdministratively')
        ->assertSee(FlightStatus::Closed->label());

    expect($flight->refresh()->status)->toBe(FlightStatus::Closed);
});

function closureUiReadyFlight(): array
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
    closureUiFuelLocation();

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

function closureUiFuelLocation(): FuelLocation
{
    $airport = Airport::query()->create([
        'code' => 'CUI'.fake()->unique()->numberBetween(100, 999),
        'name' => 'Aeropuerto demo UI cierre',
        'city' => 'Demo',
        'country' => 'Ecuador',
        'is_active' => true,
    ]);

    return FuelLocation::query()->create([
        'name' => 'Tanque UI cierre '.fake()->unique()->uuid(),
        'airport_id' => $airport->id,
        'is_active' => true,
    ]);
}
