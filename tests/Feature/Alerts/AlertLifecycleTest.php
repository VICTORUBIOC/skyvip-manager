<?php

use App\Actions\Alerts\AcknowledgeAlert;
use App\Actions\Alerts\EvaluateFlightAlertsAction;
use App\Actions\Alerts\ResolveAlert;
use App\Actions\Checklists\CompleteFlightChecklistItem;
use App\Actions\Checklists\CreateChecklistTemplate;
use App\Actions\Checklists\GenerateFlightChecklist;
use App\Enums\Access\RoleName;
use App\Enums\Alerts\AlertSource;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Flights\FlightStatus;
use App\Models\Alert;
use App\Models\Flight;
use App\Models\FlightType;
use App\Models\Pilot;
use App\Models\User;
use App\ValueObjects\Checklists\ChecklistTemplateData;
use App\ValueObjects\Checklists\ChecklistTemplateItemData;
use Database\Seeders\RolesAndPermissionsSeeder;

test('flight alert evaluation deduplicates and auto resolves conditions', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $flight = Flight::factory()->create([
        'flight_type_id' => FlightType::factory()->create(['is_training' => true])->id,
        'pilot_id' => null,
        'instructor_id' => null,
    ]);

    app(EvaluateFlightAlertsAction::class)->handle($flight);
    app(EvaluateFlightAlertsAction::class)->handle($flight->refresh());

    expect(Alert::where('flight_id', $flight->id)->where('status', AlertStatus::Open)->count())->toBe(3);
    expect(Alert::where('source', AlertSource::ChecklistTemplateMissing->value.':'.$flight->id)->count())->toBe(1);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);
    $checklist = app(GenerateFlightChecklist::class)->handle($flight->refresh(), app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist alerta lifecycle demo',
        phase: 'preflight',
        version: 1,
        items: [new ChecklistTemplateItemData(label: 'Item lifecycle demo')],
    )));

    foreach ($checklist->items as $item) {
        app(CompleteFlightChecklistItem::class)->handle($actor, $item);
    }

    $flight->update([
        'pilot_id' => Pilot::factory()->create()->id,
        'instructor_id' => Pilot::factory()->create()->id,
    ]);

    app(EvaluateFlightAlertsAction::class)->handle($flight->refresh());

    expect(Alert::where('flight_id', $flight->id)->where('status', AlertStatus::Open)->count())->toBe(0);
    expect(Alert::where('flight_id', $flight->id)->where('status', AlertStatus::Resolved)->count())->toBe(3);
});

test('alerts can be acknowledged and resolved with user audit', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Operations->value);
    $alert = Alert::factory()->create();

    app(AcknowledgeAlert::class)->handle($alert, $user);

    expect($alert->refresh()->status)->toBe(AlertStatus::Acknowledged);
    expect($alert->acknowledged_by_user_id)->toBe($user->id);

    app(ResolveAlert::class)->handle($alert->refresh(), $user, 'Resuelta en prueba.');

    expect($alert->refresh()->status)->toBe(AlertStatus::Resolved);
    expect($alert->resolved_by_user_id)->toBe($user->id);
    expect($alert->resolution_notes)->toBe('Resuelta en prueba.');
});

test('scheduled command evaluates flight alerts idempotently', function () {
    $flight = Flight::factory()->create([
        'status' => FlightStatus::Scheduled,
        'pilot_id' => null,
    ]);

    $this->artisan('skyvip:evaluate-alerts')
        ->expectsOutput('Alertas evaluadas para 1 vuelos.')
        ->assertExitCode(0);

    $this->artisan('skyvip:evaluate-alerts')->assertExitCode(0);

    expect(Alert::where('source', AlertSource::PilotMissing->value.':'.$flight->id)->count())->toBe(1);
});
