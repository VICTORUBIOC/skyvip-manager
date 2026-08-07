<?php

use App\Enums\Access\RoleName;
use App\Filament\Pages\RoutesHub;
use App\Models\Airport;
use App\Models\Route;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

test('routes hub shows the configured reverse route in the existing list', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $user = User::factory()->create();
    $user->assignRole(RoleName::Administrator->value);

    $origin = Airport::factory()->create(['code' => 'UIO']);
    $destination = Airport::factory()->create(['code' => 'CUE']);
    $outbound = Route::factory()->create([
        'origin_airport_id' => $origin->id,
        'destination_airport_id' => $destination->id,
        'name' => 'Quito a Cuenca',
    ]);
    Route::factory()->create([
        'origin_airport_id' => $destination->id,
        'destination_airport_id' => $origin->id,
        'name' => 'Cuenca a Quito',
    ]);

    Livewire::actingAs($user)
        ->test(RoutesHub::class)
        ->set('search', $outbound->name)
        ->assertSee('Ruta inversa')
        ->assertSee('Cuenca a Quito')
        ->assertSee('CUE')
        ->assertSee('UIO');
});

test('cancelling reverse route creation clears the selection before another route is selected', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $user = User::factory()->create();
    $user->assignRole(RoleName::Administrator->value);

    $firstRoute = Route::factory()->create();
    $secondRoute = Route::factory()->create();

    Livewire::actingAs($user)
        ->test(RoutesHub::class)
        ->call('prepareReverse', $firstRoute->id)
        ->assertSet('reverseRouteId', $firstRoute->id)
        ->call('cancelReverse')
        ->assertSet('reverseRouteId', null)
        ->call('prepareReverse', $secondRoute->id)
        ->assertSet('reverseRouteId', $secondRoute->id);
});

test('editing a route loads its form data before opening the modal', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $user = User::factory()->create();
    $user->assignRole(RoleName::Administrator->value);

    $origin = Airport::factory()->create(['code' => 'GYE']);
    $destination = Airport::factory()->create(['code' => 'MEC']);
    $route = Route::factory()->create([
        'origin_airport_id' => $origin->id,
        'destination_airport_id' => $destination->id,
        'name' => 'Guayaquil a Manta',
        'notes' => 'Ruta operativa demo',
    ]);

    Livewire::actingAs($user)
        ->test(RoutesHub::class)
        ->call('edit', $route->id)
        ->assertSet('routeId', $route->id)
        ->assertSet('originAirportId', $origin->id)
        ->assertSet('destinationAirportId', $destination->id)
        ->assertSet('name', 'Guayaquil a Manta')
        ->assertSet('notes', 'Ruta operativa demo')
        ->assertDispatched('open-route-modal');
});
