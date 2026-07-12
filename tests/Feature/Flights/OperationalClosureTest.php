<?php

use App\Actions\Checklists\BlockFlightChecklistItem;
use App\Actions\Checklists\CompleteFlightChecklistItem;
use App\Actions\Checklists\CreateChecklistTemplate;
use App\Actions\Checklists\GenerateFlightChecklist;
use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\OperationallyCloseFlight;
use App\Actions\Flights\RecordFlightParameters;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FuelLocation;
use App\Models\Pilot;
use App\Models\User;
use App\ValueObjects\Checklists\ChecklistTemplateData;
use App\ValueObjects\Checklists\ChecklistTemplateItemData;
use App\ValueObjects\Flights\FlightParameterData;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;

test('completed flights can be operationally closed once with status history', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight] = operationalClosureReadyFlight(withCompletedChecklist: true);

    $closed = app(OperationallyCloseFlight::class)->handle($actor, $flight, 'Cierre operacional demo.');

    expect($closed->status)->toBe(FlightStatus::OperationallyClosed)
        ->and($closed->operationally_closed_at)->not->toBeNull()
        ->and($closed->statusHistory)->toHaveCount(1)
        ->and($closed->statusHistory->first()->from_status)->toBe(FlightStatus::Completed)
        ->and($closed->statusHistory->first()->to_status)->toBe(FlightStatus::OperationallyClosed)
        ->and($closed->statusHistory->first()->notes)->toBe('Cierre operacional demo.');

    $closedAt = $closed->operationally_closed_at->toISOString();

    $again = app(OperationallyCloseFlight::class)->handle($actor, $closed->refresh(), 'Reintento demo.');

    expect($again->statusHistory)->toHaveCount(1)
        ->and($again->operationally_closed_at->toISOString())->toBe($closedAt);
});

test('operational closure requires completed status and calculated parameters', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    app(OperationallyCloseFlight::class)->handle(
        $actor,
        Flight::factory()->create(['status' => FlightStatus::InProgress]),
    );
})->throws(InvalidArgumentException::class, 'Only completed flights can be operationally closed.');

test('operational closure requires calculated flight parameters', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    app(OperationallyCloseFlight::class)->handle(
        $actor,
        Flight::factory()->create(['status' => FlightStatus::Completed]),
    );
})->throws(InvalidArgumentException::class, 'Calculated flight parameters are required before operational closure.');

test('operational closure rejects pending and blocked checklists', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight] = operationalClosureReadyFlight();

    app(GenerateFlightChecklist::class)->handle($flight, operationalClosureTemplate());

    app(OperationallyCloseFlight::class)->handle($actor, $flight->refresh());
})->throws(InvalidArgumentException::class, 'Critical checklist items must be completed before operational closure.');

test('operational closure rejects flights without generated checklist', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight] = operationalClosureReadyFlight();

    app(OperationallyCloseFlight::class)->handle($actor, $flight->refresh());
})->throws(InvalidArgumentException::class, 'A generated flight checklist is required before operational closure.');

test('operational closure rejects blocked checklists first', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight] = operationalClosureReadyFlight();
    $checklist = app(GenerateFlightChecklist::class)->handle($flight, operationalClosureTemplate());
    $criticalItem = $checklist->items->firstWhere('is_critical_snapshot', true);

    app(BlockFlightChecklistItem::class)->handle($actor, $criticalItem, 'Bloqueo demo.');

    app(OperationallyCloseFlight::class)->handle($actor, $flight->refresh());
})->throws(InvalidArgumentException::class, 'Blocked flight checklists must be resolved before operational closure.');

test('pilot role cannot operationally close flights', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Pilot->value);
    $pilot = Pilot::factory()->create(['user_id' => $user->id]);

    [, $flight] = operationalClosureReadyFlight(['pilot_id' => $pilot->id]);

    app(OperationallyCloseFlight::class)->handle($user, $flight);
})->throws(AuthorizationException::class);

function operationalClosureReadyFlight(array $attributes = [], bool $withCompletedChecklist = false): array
{
    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    $flight = Flight::factory()->create(array_merge(['status' => FlightStatus::Completed], $attributes));
    operationalClosureFuelLocation();

    app(RecordFlightParameters::class)->handle($actor, $flight, new FlightParameterData(
        hobbsStart: '120.10',
        hobbsEnd: '121.20',
        flightStart: '80.00',
        flightEnd: '80.90',
        fuelBefore: '60.50',
        fuelAfter: '42.25',
    ));
    app(CalculateFlightParameters::class)->handle($actor, $flight->refresh());

    if ($withCompletedChecklist) {
        $checklist = app(GenerateFlightChecklist::class)->handle($flight->refresh(), operationalClosureTemplate());

        foreach ($checklist->items as $item) {
            app(CompleteFlightChecklistItem::class)->handle($actor, $item, 'Item completado para cierre.');
        }
    }

    return [$actor, $flight->refresh()];
}

function operationalClosureFuelLocation(): FuelLocation
{
    $airport = Airport::query()->create([
        'code' => 'OCL'.fake()->unique()->numberBetween(100, 999),
        'name' => 'Aeropuerto demo cierre operacional',
        'city' => 'Demo',
        'country' => 'Ecuador',
        'is_active' => true,
    ]);

    return FuelLocation::query()->create([
        'name' => 'Tanque cierre operacional '.fake()->unique()->uuid(),
        'airport_id' => $airport->id,
        'is_active' => true,
    ]);
}

function operationalClosureTemplate()
{
    return app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist cierre operacional demo',
        phase: 'preflight',
        version: 1,
        items: [
            new ChecklistTemplateItemData(label: 'Item normal cierre demo'),
            new ChecklistTemplateItemData(label: 'Item critico cierre demo', isCritical: true),
        ],
    ));
}
