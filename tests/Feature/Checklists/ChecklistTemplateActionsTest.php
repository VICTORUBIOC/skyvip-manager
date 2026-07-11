<?php

use App\Actions\Checklists\CreateChecklistTemplate;
use App\ValueObjects\Checklists\ChecklistTemplateData;
use App\ValueObjects\Checklists\ChecklistTemplateItemData;

test('checklist templates can be created with ordered demo items', function () {
    $template = app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist demo resumida',
        phase: 'preflight',
        version: 1,
        notes: 'Plantilla ficticia para demo; no contiene parametros tecnicos reales.',
        items: [
            new ChecklistTemplateItemData(label: 'Documentos demo revisados', section: 'General'),
            new ChecklistTemplateItemData(label: 'Condicion visual demo revisada', section: 'General', isCritical: true),
        ],
    ));

    expect($template->items)->toHaveCount(2);
    expect($template->items->pluck('sort_order')->all())->toBe([1, 2]);
    expect($template->items->last()->is_critical)->toBeTrue();
    expect($template->notes)->toContain('ficticia');
});

test('checklist template requires at least one item', function () {
    app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist vacia',
        phase: 'preflight',
        version: 1,
        items: [],
    ));
})->throws(InvalidArgumentException::class, 'Checklist template requires at least one item.');
