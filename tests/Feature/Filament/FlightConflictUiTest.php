<?php

use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\FlightDetail;
use App\Models\Aircraft;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\FlightType;
use App\Models\Route;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification;
use Livewire\Livewire;

test('flight scheduling conflict shows notification without changing the entered form data', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    [$customer, $aircraft, $route, $flightType] = flightConflictUiFixture();

    $conflictingFlight = Flight::factory()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'status' => FlightStatus::Scheduled,
        'scheduled_departure_at' => '2026-08-12 14:00:00',
        'scheduled_arrival_at' => '2026-08-12 15:00:00',
    ]);

    $managedFlight = Flight::factory()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'status' => FlightStatus::PendingAssignment,
        'scheduled_departure_at' => null,
        'scheduled_arrival_at' => null,
        'passenger_count' => 0,
        'dispatch_notes' => null,
    ]);

    Livewire::actingAs($actor)
        ->test(FlightDetail::class, ['record' => $managedFlight->id])
        ->set('manageScheduledDepartureAt', '2026-08-12T09:30')
        ->set('manageScheduledArrivalAt', '2026-08-12T10:30')
        ->set('managePassengerCount', 3)
        ->set('manageDispatchNotes', 'Mantener estos datos en pantalla.')
        ->call('manageFlight')
        ->assertHasNoErrors()
        ->assertSet('manageScheduledDepartureAt', '2026-08-12T09:30')
        ->assertSet('manageScheduledArrivalAt', '2026-08-12T10:30')
        ->assertSet('managePassengerCount', 3)
        ->assertSet('manageDispatchNotes', 'Mantener estos datos en pantalla.');

    $managedFlight->refresh();

    expect($managedFlight->status)->toBe(FlightStatus::PendingAssignment);
    expect($managedFlight->scheduled_departure_at)->toBeNull();
    expect($managedFlight->scheduled_arrival_at)->toBeNull();
    expect($managedFlight->passenger_count)->toBe(0);
    expect($managedFlight->dispatch_notes)->toBeNull();
    expect($managedFlight->statusHistory()->count())->toBe(0);

    $notifications = new Notifications;
    $notifications->mount();

    $notification = $notifications->notifications->first();

    expect($notification)->toBeInstanceOf(Notification::class);
    expect($notification->getTitle())->toBe('Conflicto de programación');
    expect($notification->getBody())->toContain('La aeronave');
    expect($notification->getBody())->toContain($aircraft->registration);
    expect($notification->getBody())->toContain('vuelo #'.$conflictingFlight->id);
    expect($notification->getBody())->toContain('Ajusta el horario');
    expect($notification->getActions())->toHaveCount(1);
    expect($notification->getActions()[0]->getUrl())->toContain('/admin/flights/'.$conflictingFlight->id);
});

/**
 * @return array{0: Customer, 1: Aircraft, 2: Route, 3: FlightType}
 */
function flightConflictUiFixture(): array
{
    return [
        Customer::factory()->create(),
        Aircraft::factory()->create(),
        Route::factory()->create(),
        FlightType::factory()->create(),
    ];
}
