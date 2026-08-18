<?php

use App\Actions\Flights\ChangeFlightStatus;
use App\Enums\Access\PermissionName;
use App\Enums\Access\RoleName;
use App\Enums\Checklists\ChecklistStatus;
use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\FlightChecklist;
use App\Models\Pilot;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

test('authorized users can change flight status with history', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    $flight = Flight::factory()->create([
        'status' => FlightStatus::Scheduled,
        'pilot_id' => Pilot::factory()->create()->id,
    ]);
    FlightChecklist::query()->create([
        'flight_id' => $flight->id,
        'status' => ChecklistStatus::Completed,
        'name_snapshot' => 'Checklist estado demo',
        'phase_snapshot' => 'preflight',
        'version_snapshot' => 1,
    ]);

    $preFlight = app(ChangeFlightStatus::class)->handle(
        actor: $actor,
        flight: $flight,
        toStatus: FlightStatus::PreFlight,
        notes: 'Pre-vuelo iniciado por despacho demo.',
    );

    expect($preFlight->status)->toBe(FlightStatus::PreFlight);
    expect($preFlight->statusHistory)->toHaveCount(1);
    expect($preFlight->statusHistory->first()->from_status)->toBe(FlightStatus::Scheduled);
    expect($preFlight->statusHistory->first()->to_status)->toBe(FlightStatus::PreFlight);

    $this->assertDatabaseHas('flight_status_history', [
        'flight_id' => $flight->id,
        'from_status' => FlightStatus::Scheduled->value,
        'to_status' => FlightStatus::PreFlight->value,
        'changed_by_user_id' => $actor->id,
    ]);
});

test('flight status workflow rejects invalid transitions', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    $flight = Flight::factory()->create(['status' => FlightStatus::Scheduled]);

    app(ChangeFlightStatus::class)->handle(
        actor: $actor,
        flight: $flight,
        toStatus: FlightStatus::PostFlight,
    );
})->throws(InvalidArgumentException::class, 'Flight transition [scheduled -> post_flight] is not allowed.');

test('pilot role can change flight status but cannot create flights', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $pilot = User::factory()->create();
    $pilot->assignRole(RoleName::Pilot->value);

    expect($pilot->can(PermissionName::ChangeFlightStatus->value))->toBeTrue();
    expect($pilot->can(PermissionName::CreateFlights->value))->toBeFalse();
});
