<?php

use App\Actions\Checklists\CreateChecklistTemplate;
use App\Actions\Checklists\GenerateFlightChecklist;
use App\Enums\Access\RoleName;
use App\Enums\Checklists\ChecklistStatus;
use App\Filament\Pages\FlightDetail;
use App\Models\Flight;
use App\Models\User;
use App\ValueObjects\Checklists\ChecklistTemplateData;
use App\ValueObjects\Checklists\ChecklistTemplateItemData;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

test('flight detail renders a responsive operational checklist', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$user, $flight, $checklist] = checklistUiFixture();

    $this->actingAs($user)
        ->get(FlightDetail::getUrl(['record' => $flight->id], panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Checklist')
        ->assertSee('Checklist UI demo')
        ->assertSee('Item normal demo')
        ->assertSee('Item critico demo')
        ->assertSee('Critico')
        ->assertSee('min-h-10', false)
        ->assertSee('sm:grid-cols', false);

    Livewire::actingAs($user)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->call('startChecklist', $checklist->id)
        ->assertSee(ChecklistStatus::InProgress->value)
        ->call('completeChecklistItem', $checklist->items->firstWhere('is_critical_snapshot', false)->id)
        ->assertSee('Avance: 1/2')
        ->call('blockChecklistItem', $checklist->items->firstWhere('is_critical_snapshot', true)->id)
        ->assertSee(ChecklistStatus::Blocked->value)
        ->assertSee('Bloqueado desde detalle de vuelo.');

    expect($checklist->refresh()->status)->toBe(ChecklistStatus::Blocked);
});

function checklistUiFixture(): array
{
    $user = User::factory()->create();
    $user->assignRole(RoleName::Operations->value);

    $flight = Flight::factory()->create();
    $template = app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist UI demo',
        phase: 'preflight',
        version: 1,
        items: [
            new ChecklistTemplateItemData(label: 'Item normal demo', section: 'General'),
            new ChecklistTemplateItemData(label: 'Item critico demo', section: 'General', isCritical: true),
        ],
    ));

    $checklist = app(GenerateFlightChecklist::class)->handle($flight, $template);

    return [$user, $flight, $checklist];
}
