<?php

use App\Actions\Checklists\CompleteFlightChecklistItem;
use App\Actions\Checklists\CreateChecklistTemplate;
use App\Actions\Checklists\GenerateFlightChecklist;
use App\Actions\Checklists\StartFlightChecklist;
use App\Enums\Checklists\ChecklistStatus;
use App\Models\Flight;
use App\Models\User;
use App\ValueObjects\Checklists\ChecklistTemplateData;
use App\ValueObjects\Checklists\ChecklistTemplateItemData;

test('flight checklist can be started by a user', function () {
    [$user, $checklist] = executableChecklist();

    $started = app(StartFlightChecklist::class)->handle($user, $checklist);

    expect($started->status)->toBe(ChecklistStatus::InProgress);
    expect($started->started_by_user_id)->toBe($user->id);
    expect($started->started_at)->not->toBeNull();
});

test('completing all checklist items completes checklist', function () {
    [$user, $checklist] = executableChecklist();

    foreach ($checklist->items as $item) {
        app(CompleteFlightChecklistItem::class)->handle($user, $item, 'Item demo completado.');
    }

    $checklist->refresh();

    expect($checklist->status)->toBe(ChecklistStatus::Completed);
    expect($checklist->completed_by_user_id)->toBe($user->id);
    expect($checklist->items()->where('status', ChecklistStatus::Completed->value)->count())->toBe(2);
});

function executableChecklist(): array
{
    $template = app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist ejecucion demo',
        phase: 'preflight',
        version: 1,
        items: [
            new ChecklistTemplateItemData(label: 'Item demo A'),
            new ChecklistTemplateItemData(label: 'Item demo B'),
        ],
    ));

    return [
        User::factory()->create(),
        app(GenerateFlightChecklist::class)->handle(Flight::factory()->create(), $template),
    ];
}
