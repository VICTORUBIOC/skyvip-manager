<?php

use App\Actions\Flights\CancelFlight;
use App\Actions\Flights\ChangeFlightStatus;
use App\Actions\Flights\RescheduleFlight;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Exceptions\FlightConflictException;
use App\Filament\Pages\FlightDetail;
use App\Models\Flight;
use App\Models\Pilot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

test('an unassigned flight can be cancelled while preserving its history', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    $flight = Flight::factory()->create([
        'status' => FlightStatus::PendingAssignment,
        'scheduled_departure_at' => null,
        'scheduled_arrival_at' => null,
    ]);

    $cancelled = app(CancelFlight::class)->handle($actor, $flight, 'Cliente canceló antes de despacho.');

    expect($cancelled->id)->toBe($flight->id)
        ->and($cancelled->status)->toBe(FlightStatus::Cancelled)
        ->and($cancelled->statusHistory)->toHaveCount(1)
        ->and($cancelled->statusHistory->first()->from_status)->toBe(FlightStatus::PendingAssignment)
        ->and($cancelled->statusHistory->first()->to_status)->toBe(FlightStatus::Cancelled);

    expect(fn () => app(ChangeFlightStatus::class)->handle($actor, $cancelled, FlightStatus::Scheduled))
        ->toThrow(AuthorizationException::class);
});

test('a managed flight cannot be cancelled', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    $flight = Flight::factory()->create(['status' => FlightStatus::Scheduled]);

    app(CancelFlight::class)->handle($actor, $flight);
})->throws(InvalidArgumentException::class, 'Solo se puede cancelar un vuelo antes de su gestión inicial.');

test('rescheduling updates only the schedule of the same flight', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);
    $pilot = Pilot::factory()->create();

    $flight = Flight::factory()->create([
        'status' => FlightStatus::Scheduled,
        'pilot_id' => $pilot->id,
        'passenger_count' => 4,
        'dispatch_notes' => 'Conservar despacho.',
        'scheduled_departure_at' => CarbonImmutable::parse('2026-09-10 14:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-09-10 15:00:00', 'UTC'),
    ]);

    $rescheduled = app(RescheduleFlight::class)->handle(
        actor: $actor,
        flight: $flight,
        scheduledDepartureAt: CarbonImmutable::parse('2026-09-11 14:30:00', 'UTC'),
        scheduledArrivalAt: CarbonImmutable::parse('2026-09-11 15:45:00', 'UTC'),
    );

    expect($rescheduled->id)->toBe($flight->id)
        ->and($rescheduled->status)->toBe(FlightStatus::Scheduled)
        ->and($rescheduled->scheduled_departure_at->toDateTimeString())->toBe('2026-09-11 14:30:00')
        ->and($rescheduled->scheduled_arrival_at->toDateTimeString())->toBe('2026-09-11 15:45:00')
        ->and($rescheduled->pilot_id)->toBe($pilot->id)
        ->and($rescheduled->passenger_count)->toBe(4)
        ->and($rescheduled->dispatch_notes)->toBe('Conservar despacho.');
});

test('rescheduling reuses the scheduling conflict validation', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    $flight = Flight::factory()->create([
        'status' => FlightStatus::Scheduled,
        'scheduled_departure_at' => CarbonImmutable::parse('2026-09-10 14:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-09-10 15:00:00', 'UTC'),
    ]);

    Flight::factory()->create([
        'aircraft_id' => $flight->aircraft_id,
        'status' => FlightStatus::Scheduled,
        'scheduled_departure_at' => CarbonImmutable::parse('2026-09-11 14:00:00', 'UTC'),
        'scheduled_arrival_at' => CarbonImmutable::parse('2026-09-11 15:00:00', 'UTC'),
    ]);

    app(RescheduleFlight::class)->handle(
        actor: $actor,
        flight: $flight,
        scheduledDepartureAt: CarbonImmutable::parse('2026-09-11 14:30:00', 'UTC'),
        scheduledArrivalAt: CarbonImmutable::parse('2026-09-11 15:30:00', 'UTC'),
    );
})->throws(FlightConflictException::class);

test('flight detail exposes cancellation before management and reprogramming after it', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    $pending = Flight::factory()->create([
        'status' => FlightStatus::PendingAssignment,
        'scheduled_departure_at' => null,
        'scheduled_arrival_at' => null,
    ]);
    $scheduled = Flight::factory()->create(['status' => FlightStatus::Scheduled]);

    Livewire::actingAs($actor)
        ->test(FlightDetail::class, ['record' => $pending->id])
        ->assertSee('Cancelar vuelo')
        ->assertDontSee('Guardar reprogramación');

    Livewire::actingAs($actor)
        ->test(FlightDetail::class, ['record' => $scheduled->id])
        ->assertSee('Reprogramar vuelo')
        ->assertSee('Guardar reprogramación')
        ->assertDontSee('Cancelar vuelo');
});
