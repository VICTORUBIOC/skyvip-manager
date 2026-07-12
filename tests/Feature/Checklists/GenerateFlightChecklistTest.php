<?php

use App\Actions\Checklists\CreateChecklistTemplate;
use App\Actions\Checklists\GenerateFlightChecklist;
use App\Actions\Flights\CreateFlight;
use App\Enums\Access\RoleName;
use App\Enums\Alerts\AlertSource;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Checklists\ChecklistStatus;
use App\Models\Aircraft;
use App\Models\AircraftModel;
use App\Models\Alert;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\FlightType;
use App\Models\Route;
use App\Models\User;
use App\ValueObjects\Checklists\ChecklistTemplateData;
use App\ValueObjects\Checklists\ChecklistTemplateItemData;
use App\ValueObjects\Flights\FlightData;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;

test('flight checklist is generated from template snapshots', function () {
    $template = app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist demo vuelo',
        phase: 'preflight',
        version: 2,
        notes: 'Plantilla ficticia para demo.',
        items: [
            new ChecklistTemplateItemData(label: 'Item demo A', section: 'General'),
            new ChecklistTemplateItemData(label: 'Item demo B', section: 'General', isCritical: true),
        ],
    ));
    $flight = Flight::factory()->create();

    $checklist = app(GenerateFlightChecklist::class)->handle($flight, $template);

    expect($checklist->status)->toBe(ChecklistStatus::Pending);
    expect($checklist->name_snapshot)->toBe('Checklist demo vuelo');
    expect($checklist->version_snapshot)->toBe(2);
    expect($checklist->items)->toHaveCount(2);
    expect($checklist->items->last()->label_snapshot)->toBe('Item demo B');
    expect($checklist->items->last()->is_critical_snapshot)->toBeTrue();
});

test('flight checklist generation selects compatible template and is idempotent per flight', function () {
    [$flight, $aircraftModel, $flightType] = checklistCompatibleFlightFixture();

    $template = app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist demo unica',
        phase: 'preflight',
        version: 1,
        aircraftModelId: $aircraftModel->id,
        flightTypeId: $flightType->id,
        items: [new ChecklistTemplateItemData(label: 'Item demo')],
    ));
    $otherTemplate = app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist demo alternativa',
        phase: 'preflight',
        version: 1,
        items: [new ChecklistTemplateItemData(label: 'Item alterno')],
    ));

    $first = app(GenerateFlightChecklist::class)->handle($flight);
    $second = app(GenerateFlightChecklist::class)->handle($flight, $otherTemplate);

    expect($second->id)->toBe($first->id);
    expect($first->checklist_template_id)->toBe($template->id);
    expect($flight->checklists()->count())->toBe(1);
});

test('direct flight creation generates a checklist automatically', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$flight, $aircraftModel, $flightType] = checklistCompatibleFlightFixture();
    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist creacion directa demo',
        phase: 'preflight',
        version: 1,
        aircraftModelId: $aircraftModel->id,
        flightTypeId: $flightType->id,
        items: [new ChecklistTemplateItemData(label: 'Item automatico')],
    ));

    $created = app(CreateFlight::class)->handle($actor, new FlightData(
        customerId: $flight->customer_id,
        aircraftId: $flight->aircraft_id,
        flightTypeId: $flight->flight_type_id,
        scheduledDepartureAt: CarbonImmutable::parse('2026-08-22 09:00:00', 'America/Guayaquil'),
        scheduledArrivalAt: CarbonImmutable::parse('2026-08-22 10:00:00', 'America/Guayaquil'),
        routeId: Route::factory()->create()->id,
    ));

    expect($created->checklists)->toHaveCount(1);
    expect($created->checklists->first()->items)->toHaveCount(1);
});

test('missing compatible template records a deduplicated alert', function () {
    [$flight] = checklistCompatibleFlightFixture();

    $first = app(GenerateFlightChecklist::class)->handle($flight);
    $second = app(GenerateFlightChecklist::class)->handle($flight);

    expect($first)->toBeNull();
    expect($second)->toBeNull();
    expect(Alert::query()
        ->where('source', AlertSource::ChecklistTemplateMissing->value.':'.$flight->id)
        ->where('status', AlertStatus::Open->value)
        ->count())->toBe(1);
});

function checklistCompatibleFlightFixture(): array
{
    $aircraftModel = AircraftModel::factory()->create();
    $aircraft = Aircraft::factory()->create(['aircraft_model_id' => $aircraftModel->id]);
    $flightType = FlightType::factory()->create();
    $flight = Flight::factory()->create([
        'customer_id' => Customer::factory()->create()->id,
        'aircraft_id' => $aircraft->id,
        'flight_type_id' => $flightType->id,
    ]);

    return [$flight, $aircraftModel, $flightType];
}
