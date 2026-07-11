<?php

use App\Actions\Flights\ChangeFlightStatus;
use App\Enums\Access\PermissionName;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

test('authorized users can change flight status with history', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    $flight = Flight::factory()->create(['status' => FlightStatus::Scheduled]);

    $confirmed = app(ChangeFlightStatus::class)->handle(
        actor: $actor,
        flight: $flight,
        toStatus: FlightStatus::Confirmed,
        notes: 'Confirmado por despacho demo.',
    );

    expect($confirmed->status)->toBe(FlightStatus::Confirmed);
    expect($confirmed->statusHistory)->toHaveCount(1);
    expect($confirmed->statusHistory->first()->from_status)->toBe(FlightStatus::Scheduled);
    expect($confirmed->statusHistory->first()->to_status)->toBe(FlightStatus::Confirmed);

    $this->assertDatabaseHas('flight_status_history', [
        'flight_id' => $flight->id,
        'from_status' => FlightStatus::Scheduled->value,
        'to_status' => FlightStatus::Confirmed->value,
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
        toStatus: FlightStatus::Completed,
    );
})->throws(InvalidArgumentException::class, 'Flight transition [scheduled -> completed] is not allowed.');

test('pilot role can change flight status but cannot create flights', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $pilot = User::factory()->create();
    $pilot->assignRole(RoleName::Pilot->value);

    expect($pilot->can(PermissionName::ChangeFlightStatus->value))->toBeTrue();
    expect($pilot->can(PermissionName::CreateFlights->value))->toBeFalse();
});
