<?php

use App\Enums\Alerts\AlertSeverity;
use App\Enums\Finance\FinancialCategory;
use App\Enums\Flights\FlightStatus;
use App\Models\Aircraft;
use App\Models\AircraftModel;
use App\Models\Alert;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\FlightFinancialEntry;
use App\Models\FuelMovement;
use App\Models\Pilot;
use App\Models\Route;
use App\Models\Student;
use App\Models\TariffVersion;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

test('demo seeder creates the required fictitious cycle one data', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(DemoDataSeeder::class);

    expect(User::where('email', 'victor.rubio@skyvip.test')->exists())->toBeTrue();
    expect(User::where('email', 'gerencia.demo@skyvip.test')->exists())->toBeTrue();
    expect(User::where('email', 'operaciones.demo@skyvip.test')->exists())->toBeTrue();
    expect(User::where('email', 'piloto.demo@skyvip.test')->exists())->toBeTrue();
    expect(User::where('email', 'instructor.demo@skyvip.test')->exists())->toBeTrue();
    expect(User::where('email', 'mantenimiento.demo@skyvip.test')->exists())->toBeTrue();
    expect(Aircraft::where('registration', 'HC-CAI')->exists())->toBeTrue();
    expect(Aircraft::where('registration', 'HC-COV')->exists())->toBeTrue();
    expect(Pilot::count())->toBeGreaterThanOrEqual(2);
    expect(Student::whereHas('customer', fn ($query) => $query->where('email', 'cliente.demo@skyvip.test'))->exists())->toBeTrue();
    expect(Route::count())->toBeGreaterThanOrEqual(2);
    expect(TariffVersion::where('name', 'Tarifario demo provisional 2026')->exists())->toBeTrue();
    expect(Flight::where('status', FlightStatus::Scheduled)->count())->toBeGreaterThanOrEqual(2);
    expect(Alert::where('severity', AlertSeverity::High)->exists())->toBeTrue();
    expect(FuelMovement::where('source', 'demo_receipt:initial')->exists())->toBeTrue();
    expect(FlightFinancialEntry::where('category', FinancialCategory::Revenue->value)->exists())->toBeTrue();
    expect(FlightFinancialEntry::where('category', FinancialCategory::DirectMargin->value)->exists())->toBeTrue();
});

test('demo seeder is idempotent for unique demo records', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(DemoDataSeeder::class);
    $this->seed(DemoDataSeeder::class);

    expect(Aircraft::where('registration', 'HC-CAI')->count())->toBe(1);
    expect(Aircraft::where('registration', 'HC-COV')->count())->toBe(1);
    expect(TariffVersion::where('name', 'Tarifario demo provisional 2026')->count())->toBe(1);
    expect(User::where('email', 'gerencia.demo@skyvip.test')->count())->toBe(1);
    expect(FuelMovement::where('source', 'demo_receipt:initial')->count())->toBe(1);
    expect(FlightFinancialEntry::where('category', FinancialCategory::DirectMargin->value)->count())->toBe(1);
});

test('demo seeder reconciles legacy pilot demo emails by license number', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    Pilot::query()->create([
        'email' => 'victor.rubio@skyvip.test',
        'name' => 'Victor Rubio',
        'license_number' => 'DEMO-PILOT-001',
        'is_active' => true,
    ]);

    $this->seed(DemoDataSeeder::class);

    expect(Pilot::where('license_number', 'DEMO-PILOT-001')->count())->toBe(1);
    expect(Pilot::where('license_number', 'DEMO-PILOT-001')->first()->email)->toBe('piloto.demo@skyvip.test');
});

test('core factories create valid related records', function () {
    $aircraft = Aircraft::factory()->create();
    $customer = Customer::factory()->create();

    expect($aircraft->aircraftModel)->toBeInstanceOf(AircraftModel::class);
    expect($customer->name)->not->toBeEmpty();
});
