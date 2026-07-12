<?php

use App\Enums\Alerts\AlertSeverity;
use App\Enums\Finance\FinancialCategory;
use App\Enums\Fuel\FuelMovementType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('derived module tables exist with expected columns', function (string $table, array $columns) {
    expect(Schema::hasTable($table))->toBeTrue();
    expect(Schema::hasColumns($table, $columns))->toBeTrue();
})->with([
    'student programs' => [
        'student_programs',
        ['id', 'name', 'description', 'target_flight_hours', 'is_active', 'created_at', 'updated_at'],
    ],
    'student enrollments' => [
        'student_enrollments',
        [
            'id',
            'student_id',
            'student_program_id',
            'started_on',
            'completed_on',
            'status',
            'credited_flight_hours',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
    'student flight credits' => [
        'student_flight_credits',
        ['id', 'student_enrollment_id', 'flight_id', 'credited_flight_hours', 'credited_at', 'notes', 'created_at', 'updated_at'],
    ],
    'fuel locations' => [
        'fuel_locations',
        ['id', 'name', 'airport_id', 'is_active', 'notes', 'created_at', 'updated_at'],
    ],
    'fuel movements' => [
        'fuel_movements',
        [
            'id',
            'fuel_location_id',
            'flight_id',
            'aircraft_id',
            'type',
            'source',
            'quantity',
            'unit_cost',
            'currency',
            'occurred_at',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
    'maintenance rules' => [
        'maintenance_rules',
        [
            'id',
            'aircraft_model_id',
            'aircraft_id',
            'name',
            'counter_basis',
            'interval_hours',
            'interval_days',
            'blocks_aircraft',
            'is_active',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
    'maintenance events' => [
        'maintenance_events',
        [
            'id',
            'maintenance_rule_id',
            'aircraft_id',
            'flight_id',
            'status',
            'title',
            'due_hobbs_hours',
            'due_flight_hours',
            'due_on',
            'completed_at',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
    'flight financial entries' => [
        'flight_financial_entries',
        ['id', 'flight_id', 'category', 'source', 'description', 'amount', 'currency', 'snapshot', 'created_at', 'updated_at'],
    ],
    'alerts' => [
        'alerts',
        [
            'id',
            'type',
            'severity',
            'title',
            'message',
            'status',
            'source',
            'fingerprint',
            'flight_id',
            'aircraft_id',
            'flight_checklist_id',
            'assigned_to_user_id',
            'detected_at',
            'acknowledged_at',
            'acknowledged_by_user_id',
            'resolved_at',
            'resolved_by_user_id',
            'resolution_notes',
            'created_at',
            'updated_at',
        ],
    ],
]);

test('derived modules use enum defaults and decimals without formulas', function () {
    $flightId = insertDerivedModuleFlight();

    $fuelLocationId = DB::table('fuel_locations')->insertGetId([
        'name' => 'Demo Fuel Location',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $fuelMovementId = DB::table('fuel_movements')->insertGetId([
        'fuel_location_id' => $fuelLocationId,
        'flight_id' => $flightId,
        'type' => FuelMovementType::Issue->value,
        'quantity' => '25.50',
        'occurred_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $financialEntryId = DB::table('flight_financial_entries')->insertGetId([
        'flight_id' => $flightId,
        'description' => 'Demo cost',
        'amount' => '125.75',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $alertId = DB::table('alerts')->insertGetId([
        'title' => 'Demo alert',
        'flight_id' => $flightId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $fuelMovement = DB::table('fuel_movements')->where('id', $fuelMovementId)->first();
    $financialEntry = DB::table('flight_financial_entries')->where('id', $financialEntryId)->first();
    $alert = DB::table('alerts')->where('id', $alertId)->first();

    expect($fuelMovement->type)->toBe(FuelMovementType::Issue->value);
    expect((string) $fuelMovement->quantity)->toBe('25.5');
    expect($financialEntry->category)->toBe(FinancialCategory::DirectCost->value);
    expect((string) $financialEntry->amount)->toBe('125.75');
    expect($alert->severity)->toBe(AlertSeverity::Info->value);
    expect($alert->status)->toBe('open');
});

function insertDerivedModuleFlight(): int
{
    $modelId = DB::table('aircraft_models')->insertGetId([
        'manufacturer' => 'Demo',
        'name' => 'Derived Model',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $aircraftId = DB::table('aircraft')->insertGetId([
        'aircraft_model_id' => $modelId,
        'registration' => 'HC-DER',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $customerId = DB::table('customers')->insertGetId([
        'name' => 'Demo Customer',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $flightTypeId = DB::table('flight_types')->insertGetId([
        'code' => 'DER',
        'name' => 'Derived Flight',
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
