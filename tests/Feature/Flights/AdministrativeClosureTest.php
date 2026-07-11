<?php

use App\Actions\Flights\AdministrativelyCloseFlight;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;

test('management can administratively close operationally closed flights once', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Management->value);
    $flight = Flight::factory()->create([
        'status' => FlightStatus::OperationallyClosed,
        'operationally_closed_at' => now(),
    ]);

    $closed = app(AdministrativelyCloseFlight::class)->handle($actor, $flight, 'Cierre administrativo demo.');

    expect($closed->status)->toBe(FlightStatus::AdministrativelyClosed)
        ->and($closed->administratively_closed_at)->not->toBeNull()
        ->and($closed->statusHistory)->toHaveCount(1)
        ->and($closed->statusHistory->first()->from_status)->toBe(FlightStatus::OperationallyClosed)
        ->and($closed->statusHistory->first()->to_status)->toBe(FlightStatus::AdministrativelyClosed)
        ->and($closed->statusHistory->first()->notes)->toBe('Cierre administrativo demo.');

    $closedAt = $closed->administratively_closed_at->toISOString();

    $again = app(AdministrativelyCloseFlight::class)->handle($actor, $closed->refresh(), 'Reintento demo.');

    expect($again->statusHistory)->toHaveCount(1)
        ->and($again->administratively_closed_at->toISOString())->toBe($closedAt);
});

test('administrative closure requires operational closure first', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Management->value);

    app(AdministrativelyCloseFlight::class)->handle(
        $actor,
        Flight::factory()->create(['status' => FlightStatus::Completed]),
    );
})->throws(InvalidArgumentException::class, 'Only operationally closed flights can be administratively closed.');

test('operations role cannot administratively close flights', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    app(AdministrativelyCloseFlight::class)->handle(
        $actor,
        Flight::factory()->create(['status' => FlightStatus::OperationallyClosed]),
    );
})->throws(AuthorizationException::class);
