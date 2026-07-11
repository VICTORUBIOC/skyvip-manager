<?php

use App\Actions\Checklists\CreateChecklistTemplate;
use App\Actions\Checklists\GenerateFlightChecklist;
use App\Enums\Checklists\ChecklistStatus;
use App\Models\Flight;
use App\ValueObjects\Checklists\ChecklistTemplateData;
use App\ValueObjects\Checklists\ChecklistTemplateItemData;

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

test('flight checklist generation is idempotent for same template and flight', function () {
    $template = app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist demo unica',
        phase: 'preflight',
        version: 1,
        items: [new ChecklistTemplateItemData(label: 'Item demo')],
    ));
    $flight = Flight::factory()->create();

    $first = app(GenerateFlightChecklist::class)->handle($flight, $template);
    $second = app(GenerateFlightChecklist::class)->handle($flight, $template);

    expect($second->id)->toBe($first->id);
    expect($flight->checklists()->count())->toBe(1);
});
