<?php

use App\Enums\Checklists\ChecklistStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('checklist tables exist with expected columns', function (string $table, array $columns) {
    expect(Schema::hasTable($table))->toBeTrue();
    expect(Schema::hasColumns($table, $columns))->toBeTrue();
})->with([
    'checklist templates' => [
        'checklist_templates',
        ['id', 'aircraft_model_id', 'name', 'phase', 'version', 'is_active', 'notes', 'created_at', 'updated_at'],
    ],
    'checklist template items' => [
        'checklist_template_items',
        [
            'id',
            'checklist_template_id',
            'section',
            'label',
            'description',
            'is_required',
            'is_critical',
            'sort_order',
            'created_at',
            'updated_at',
        ],
    ],
    'flight checklists' => [
        'flight_checklists',
        [
            'id',
            'flight_id',
            'checklist_template_id',
            'status',
            'name_snapshot',
            'phase_snapshot',
            'version_snapshot',
            'started_by_user_id',
            'completed_by_user_id',
            'started_at',
            'completed_at',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
    'flight checklist items' => [
        'flight_checklist_items',
        [
            'id',
            'flight_checklist_id',
            'checklist_template_item_id',
            'status',
            'section_snapshot',
            'label_snapshot',
            'description_snapshot',
            'is_required_snapshot',
            'is_critical_snapshot',
            'sort_order',
            'completed_by_user_id',
            'completed_at',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
]);

test('flight checklists default to pending and keep item snapshots', function () {
    $flightId = insertChecklistFlight();

    $templateId = DB::table('checklist_templates')->insertGetId([
        'name' => 'Demo Checklist',
        'phase' => 'demo',
        'version' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $templateItemId = DB::table('checklist_template_items')->insertGetId([
        'checklist_template_id' => $templateId,
        'section' => 'General',
        'label' => 'Demo item',
        'description' => 'Fictitious checklist item.',
        'sort_order' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $flightChecklistId = DB::table('flight_checklists')->insertGetId([
        'flight_id' => $flightId,
        'checklist_template_id' => $templateId,
        'name_snapshot' => 'Demo Checklist',
        'phase_snapshot' => 'demo',
        'version_snapshot' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('flight_checklist_items')->insert([
        'flight_checklist_id' => $flightChecklistId,
        'checklist_template_item_id' => $templateItemId,
        'section_snapshot' => 'General',
        'label_snapshot' => 'Demo item',
        'description_snapshot' => 'Fictitious checklist item.',
        'sort_order' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $flightChecklist = DB::table('flight_checklists')->where('id', $flightChecklistId)->first();
    $flightChecklistItem = DB::table('flight_checklist_items')->where('flight_checklist_id', $flightChecklistId)->first();

    expect($flightChecklist->status)->toBe(ChecklistStatus::Pending->value);
    expect($flightChecklistItem->status)->toBe(ChecklistStatus::Pending->value);
    expect($flightChecklistItem->label_snapshot)->toBe('Demo item');
    expect($flightChecklistItem->description_snapshot)->toBe('Fictitious checklist item.');
});

function insertChecklistFlight(): int
{
    $modelId = DB::table('aircraft_models')->insertGetId([
        'manufacturer' => 'Demo',
        'name' => 'Checklist Model',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $aircraftId = DB::table('aircraft')->insertGetId([
        'aircraft_model_id' => $modelId,
        'registration' => 'HC-CHK',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $customerId = DB::table('customers')->insertGetId([
        'name' => 'Demo Customer',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $flightTypeId = DB::table('flight_types')->insertGetId([
        'code' => 'CHK',
        'name' => 'Checklist Flight',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('flights')->insertGetId([
        'customer_id' => $customerId,
        'aircraft_id' => $aircraftId,
        'flight_type_id' => $flightTypeId,
        'scheduled_departure_at' => now()->addDay(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}
