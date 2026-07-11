<?php

use App\Actions\Checklists\BlockFlightChecklistItem;
use App\Actions\Checklists\CompleteFlightChecklistItem;
use App\Actions\Checklists\CreateChecklistTemplate;
use App\Actions\Checklists\GenerateFlightChecklist;
use App\Enums\Checklists\ChecklistStatus;
use App\Models\Flight;
use App\Models\User;
use App\ValueObjects\Checklists\ChecklistTemplateData;
use App\ValueObjects\Checklists\ChecklistTemplateItemData;

test('blocking a critical item blocks the flight checklist', function () {
    [$user, $checklist] = criticalChecklist();
    $criticalItem = $checklist->items->firstWhere('is_critical_snapshot', true);

    app(BlockFlightChecklistItem::class)->handle($user, $criticalItem, 'Bloqueo critico demo.');

    expect($criticalItem->refresh()->status)->toBe(ChecklistStatus::Blocked);
    expect($checklist->refresh()->status)->toBe(ChecklistStatus::Blocked);
    expect($checklist->notes)->toBe('Bloqueo critico demo.');
});

test('blocked checklist cannot continue item completion', function () {
    [$user, $checklist] = criticalChecklist();
    $criticalItem = $checklist->items->firstWhere('is_critical_snapshot', true);
    $regularItem = $checklist->items->firstWhere('is_critical_snapshot', false);

    app(BlockFlightChecklistItem::class)->handle($user, $criticalItem, 'Bloqueo critico demo.');

    app(CompleteFlightChecklistItem::class)->handle($user, $regularItem);
})->throws(RuntimeException::class, 'Blocked checklist items cannot be completed until the checklist is reviewed.');

function criticalChecklist(): array
{
    $template = app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist bloqueo critico demo',
        phase: 'preflight',
        version: 1,
        items: [
            new ChecklistTemplateItemData(label: 'Item critico demo', isCritical: true),
            new ChecklistTemplateItemData(label: 'Item normal demo'),
        ],
    ));

    return [
        User::factory()->create(),
        app(GenerateFlightChecklist::class)->handle(Flight::factory()->create(), $template),
    ];
}
