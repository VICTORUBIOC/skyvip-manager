<?php

use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\RecordFlightParameters;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\FlightDetail;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FuelLocation;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

test('flight detail renders closure summary and executes confirmed closures', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$operations, $management, $flight] = closureUiReadyFlight();

    $this->actingAs($operations)
        ->get(FlightDetail::getUrl(['record' => $flight->id], panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Cierre')
        ->assertSee('Calculados')
        ->assertSee('Cierre operacional')
        ->assertSee('Confirmar cierre operacional del vuelo?', false)
        ->assertSee('66')
        ->assertSee('54')
        ->assertSee('18.25');

    Livewire::actingAs($operations)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->call('closeOperationally')
        ->assertSee(FlightStatus::OperationallyClosed->value);

    expect($flight->refresh()->status)->toBe(FlightStatus::OperationallyClosed);

    Livewire::actingAs($management)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->assertSee('Confirmar cierre administrativo del vuelo?', false)
        ->call('closeAdministratively')
        ->assertSee(FlightStatus::AdministrativelyClosed->value);

    expect($flight->refresh()->status)->toBe(FlightStatus::AdministrativelyClosed);
});

function closureUiReadyFlight(): array
{
    $operations = User::factory()->create();
    $operations->assignRole(RoleName::Operations->value);

    $management = User::factory()->create();
    $management->assignRole(RoleName::Management->value);

    $flight = Flight::factory()->create(['status' => FlightStatus::Completed]);
    closureUiFuelLocation();

    app(RecordFlightParameters::class)->handle($operations, $flight, new FlightParameterData(
        hobbsStart: '120.10',
        hobbsEnd: '121.20',
        flightStart: '80.00',
        flightEnd: '80.90',
        fuelBefore: '60.50',
        fuelAfter: '42.25',
    ));
    app(CalculateFlightParameters::class)->handle($operations, $flight->refresh());
    completeDemoChecklistForFlight($operations, $flight->refresh());

    return [$operations, $management, $flight->refresh()];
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
