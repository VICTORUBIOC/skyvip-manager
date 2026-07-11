<?php

use App\Enums\Flights\FlightStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('flight tables exist with expected columns', function (string $table, array $columns) {
    expect(Schema::hasTable($table))->toBeTrue();
    expect(Schema::hasColumns($table, $columns))->toBeTrue();
})->with([
    'flights' => [
        'flights',
        [
            'id',
            'quote_id',
            'customer_id',
            'student_id',
            'aircraft_id',
            'route_id',
            'flight_type_id',
            'pilot_id',
            'instructor_id',
            'status',
            'scheduled_departure_at',
            'scheduled_arrival_at',
            'actual_departure_at',
            'actual_arrival_at',
            'passenger_count',
            'dispatch_notes',
            'operational_notes',
            'operationally_closed_at',
            'administratively_closed_at',
            'created_at',
            'updated_at',
        ],
    ],
    'flight status history' => [
        'flight_status_history',
        ['id', 'flight_id', 'from_status', 'to_status', 'changed_by_user_id', 'notes', 'created_at', 'updated_at'],
    ],
    'flight parameters' => [
        'flight_parameters',
        [
            'id',
            'flight_id',
            'hobbs_start',
            'hobbs_end',
            'flight_start',
            'flight_end',
            'flight_minutes',
            'hobbs_minutes',
            'fuel_before',
            'fuel_after',
            'fuel_consumed',
            'notes',
            'created_at',
            'updated_at',
        ],
    ],
]);

test('flights default to scheduled status', function () {
    $flightId = insertMinimalFlight();

    $flight = DB::table('flights')->where('id', $flightId)->first();

    expect($flight->status)->toBe(FlightStatus::Scheduled->value);
});

test('flight parameters keep hobbs and flight counters separated', function () {
    $flightId = insertMinimalFlight();

    DB::table('flight_parameters')->insert([
        'flight_id' => $flightId,
        'hobbs_start' => '20.10',
        'hobbs_end' => '21.40',
        'flight_start' => '15.25',
        'flight_end' => '16.30',
        'hobbs_minutes' => 78,
        'flight_minutes' => 65,
        'fuel_before' => '40.00',
        'fuel_after' => '30.00',
        'fuel_consumed' => '10.00',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $parameters = DB::table('flight_parameters')->where('flight_id', $flightId)->first();

    expect((string) $parameters->hobbs_start)->toBe('20.1');
    expect((string) $parameters->hobbs_end)->toBe('21.4');
    expect((string) $parameters->flight_start)->toBe('15.25');
    expect((string) $parameters->flight_end)->toBe('16.3');
    expect($parameters->hobbs_minutes)->toBe(78);
    expect($parameters->flight_minutes)->toBe(65);
    expect((string) $parameters->fuel_consumed)->toBe('10');
});

function insertMinimalFlight(): int
{
    $modelId = DB::table('aircraft_models')->insertGetId([
        'manufacturer' => 'Demo',
        'name' => 'Flight Model',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $aircraftId = DB::table('aircraft')->insertGetId([
        'aircraft_model_id' => $modelId,
        'registration' => 'HC-FLT',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $customerId = DB::table('customers')->insertGetId([
        'name' => 'Demo Customer',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $flightTypeId = DB::table('flight_types')->insertGetId([
        'code' => 'DEMO',
        'name' => 'Demo Flight',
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
