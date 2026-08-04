<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('catalog and fleet tables exist with expected columns', function (string $table, array $columns) {
    expect(Schema::hasTable($table))->toBeTrue();
    expect(Schema::hasColumns($table, $columns))->toBeTrue();
})->with([
    'aircraft models' => [
        'aircraft_models',
        ['id', 'manufacturer', 'name', 'variant', 'icao_type_code', 'notes', 'created_at', 'updated_at'],
    ],
    'aircraft' => [
        'aircraft',
        [
            'id',
            'aircraft_model_id',
            'registration',
            'serial_number',
            'display_name',
            'current_hobbs_hours',
            'current_flight_hours',
            'fuel_unit_cost',
            'aircraft_hourly_cost',
            'is_active',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
    'pilots' => [
        'pilots',
        ['id', 'user_id', 'name', 'email', 'phone', 'license_number', 'is_active', 'notes', 'created_at', 'updated_at'],
    ],
    'customers' => [
        'customers',
        [
            'id',
            'customer_type',
            'identification_type',
            'identification_number',
            'first_name',
            'last_name',
            'legal_name',
            'trade_name',
            'name',
            'email',
            'phone',
            'address',
            'document_reference',
            'is_active',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
    'billing profiles' => [
        'billing_profiles',
        [
            'id',
            'customer_id',
            'profile_type',
            'identification_type',
            'identification_number',
            'billing_name',
            'email',
            'phone',
            'address',
            'is_active',
            'is_default',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
    'students' => [
        'students',
        ['id', 'customer_id', 'name', 'email', 'phone', 'is_active', 'notes', 'created_at', 'updated_at'],
    ],
    'airports' => [
        'airports',
        ['id', 'code', 'name', 'city', 'country', 'is_active', 'notes', 'created_at', 'updated_at'],
    ],
    'routes' => [
        'routes',
        ['id', 'origin_airport_id', 'destination_airport_id', 'name', 'is_active', 'notes', 'created_at', 'updated_at'],
    ],
    'flight types' => [
        'flight_types',
        ['id', 'code', 'name', 'is_training', 'is_active', 'notes', 'created_at', 'updated_at'],
    ],
]);

test('aircraft keeps hobbs and flight counters separated', function () {
    $modelId = DB::table('aircraft_models')->insertGetId([
        'manufacturer' => 'Demo',
        'name' => 'Model',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('aircraft')->insert([
        'aircraft_model_id' => $modelId,
        'registration' => 'HC-XXX',
        'current_hobbs_hours' => '10.50',
        'current_flight_hours' => '8.25',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $aircraft = DB::table('aircraft')->where('registration', 'HC-XXX')->first();

    expect((string) $aircraft->current_hobbs_hours)->toBe('10.5');
    expect((string) $aircraft->current_flight_hours)->toBe('8.25');
});

test('fleet foreign keys restrict destructive parent deletes', function () {
    DB::statement('PRAGMA foreign_keys = ON');

    $modelId = DB::table('aircraft_models')->insertGetId([
        'manufacturer' => 'Demo',
        'name' => 'Restricted',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('aircraft')->insert([
        'aircraft_model_id' => $modelId,
        'registration' => 'HC-RES',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => DB::table('aircraft_models')->where('id', $modelId)->delete())
        ->toThrow(QueryException::class);
});

test('routes restrict airport deletes while in use', function () {
    DB::statement('PRAGMA foreign_keys = ON');

    $originId = DB::table('airports')->insertGetId([
        'code' => 'SEXX',
        'name' => 'Demo Origin',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $destinationId = DB::table('airports')->insertGetId([
        'code' => 'SEYY',
        'name' => 'Demo Destination',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('routes')->insert([
        'origin_airport_id' => $originId,
        'destination_airport_id' => $destinationId,
        'name' => 'Demo Route',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => DB::table('airports')->where('id', $originId)->delete())
        ->toThrow(QueryException::class);
});
