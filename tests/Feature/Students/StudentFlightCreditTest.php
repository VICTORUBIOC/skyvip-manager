<?php

use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\OperationallyCloseFlight;
use App\Actions\Flights\RecordFlightParameters;
use App\Actions\Students\CreditStudentFlightHours;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FlightType;
use App\Models\FuelLocation;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentProgram;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Config;

test('operational closure credits student flight hours once', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight, $enrollment] = studentCreditReadyFlight();

    $closed = app(OperationallyCloseFlight::class)->handle($actor, $flight, 'Cierre con credito estudiante.');

    expect($closed->status)->toBe(FlightStatus::OperationallyClosed)
        ->and($enrollment->refresh()->credited_flight_hours)->toBe('0.90')
        ->and($enrollment->flightCredits()->count())->toBe(1)
        ->and($enrollment->flightCredits()->first()->flight_id)->toBe($flight->id)
        ->and($enrollment->flightCredits()->first()->credited_flight_hours)->toBe('0.90');

    app(OperationallyCloseFlight::class)->handle($actor, $closed->refresh(), 'Reintento con credito estudiante.');

    expect($enrollment->refresh()->credited_flight_hours)->toBe('0.90')
        ->and($enrollment->flightCredits()->count())->toBe(1);
});

test('student flight credit action is idempotent and uses provisional rounding', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Config::set('skyvip.students.credit_hour_rounding', 'ceil');

    [, $flight, $enrollment] = studentCreditReadyFlight(flightMinutes: 1);

    $first = app(CreditStudentFlightHours::class)->handle($flight);
    $second = app(CreditStudentFlightHours::class)->handle($flight->refresh());

    expect($second?->id)->toBe($first?->id)
        ->and($enrollment->refresh()->credited_flight_hours)->toBe('0.02')
        ->and($enrollment->flightCredits()->count())->toBe(1);
});

test('student credit skips flights without student or non training type', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight] = baseCalculatedFlight();

    expect(app(CreditStudentFlightHours::class)->handle($flight))->toBeNull();

    $student = Student::factory()->create();
    $flight->forceFill([
        'student_id' => $student->id,
        'flight_type_id' => FlightType::factory()->create(['is_training' => false])->id,
    ])->save();

    expect(app(CreditStudentFlightHours::class)->handle($flight->refresh()))->toBeNull();
});

test('student credit requires active enrollment for training student flights', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$actor, $flight] = baseCalculatedFlight();
    $student = Student::factory()->create();
    $flight->forceFill([
        'student_id' => $student->id,
        'flight_type_id' => FlightType::factory()->create(['is_training' => true])->id,
    ])->save();

    app(CreditStudentFlightHours::class)->handle($flight->refresh());
})->throws(InvalidArgumentException::class, 'Active student enrollment is required before flight credit.');

function studentCreditReadyFlight(int $flightMinutes = 54): array
{
    [$actor, $flight] = baseCalculatedFlight(flightMinutes: $flightMinutes);

    $student = Student::factory()->create();
    $program = StudentProgram::query()->create([
        'name' => 'Programa estudiante demo '.fake()->uuid(),
        'description' => 'Programa ficticio para pruebas.',
        'is_active' => true,
    ]);
    $enrollment = StudentEnrollment::query()->create([
        'student_id' => $student->id,
        'student_program_id' => $program->id,
        'started_on' => '2026-07-01',
        'status' => 'active',
        'credited_flight_hours' => '0.00',
    ]);

    $flight->forceFill([
        'student_id' => $student->id,
        'flight_type_id' => FlightType::factory()->create(['is_training' => true])->id,
    ])->save();
    completeDemoChecklistForFlight($actor, $flight->refresh());

    return [$actor, $flight->refresh(), $enrollment];
}

function baseCalculatedFlight(int $flightMinutes = 54): array
{
    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    $flight = Flight::factory()->create([
        'status' => FlightStatus::PostFlight,
        'flight_type_id' => FlightType::factory()->create(['is_training' => false])->id,
    ]);
    studentCreditFuelLocation();

    $flightEnd = match ($flightMinutes) {
        1 => '80.01',
        default => '80.90',
    };

    app(RecordFlightParameters::class)->handle($actor, $flight, new FlightParameterData(
        hobbsStart: '120.10',
        hobbsEnd: '121.20',
        flightStart: '80.00',
        flightEnd: $flightEnd,
        fuelBefore: '60.50',
        fuelAfter: '42.25',
    ));
    app(CalculateFlightParameters::class)->handle($actor, $flight->refresh());

    return [$actor, $flight->refresh()];
}

function studentCreditFuelLocation(): FuelLocation
{
    $airport = Airport::query()->create([
        'code' => 'SCF'.fake()->unique()->numberBetween(100, 999),
        'name' => 'Aeropuerto demo credito estudiante',
        'city' => 'Demo',
        'country' => 'Ecuador',
        'is_active' => true,
    ]);

    return FuelLocation::query()->create([
        'name' => 'Tanque credito estudiante '.fake()->unique()->uuid(),
        'airport_id' => $airport->id,
        'is_active' => true,
    ]);
}
