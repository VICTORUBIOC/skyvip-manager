<?php

use App\Actions\Customers\CreateCustomer;
use App\Actions\Customers\SaveBillingProfile;
use App\Actions\Quotes\CreateQuote;
use App\Actions\Students\CreateStudent;
use App\Enums\Access\RoleName;
use App\Enums\Customers\CustomerType;
use App\Models\Aircraft;
use App\Models\AircraftHourlyRate;
use App\Models\AircraftRouteEstimate;
use App\Models\Customer;
use App\Models\FlightType;
use App\Models\Route;
use App\Models\TariffVersion;
use App\Models\User;
use App\ValueObjects\Quotes\QuoteData;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;

test('customers can be created as person and company', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    $person = app(CreateCustomer::class)->handle($actor, [
        'customer_type' => 'person',
        'identification_type' => 'demo_id',
        'identification_number' => 'P-001',
        'first_name' => 'Ana',
        'last_name' => 'Demo',
        'email' => 'ana.demo@skyvip.test',
        'phone' => '0991000000',
        'address' => 'Direccion ficticia',
    ]);

    $company = app(CreateCustomer::class)->handle($actor, [
        'customer_type' => 'company',
        'identification_type' => 'demo_ruc',
        'identification_number' => 'C-001',
        'legal_name' => 'Empresa Demo S.A.',
        'trade_name' => 'Empresa Demo',
        'email' => 'empresa.customer@skyvip.test',
    ]);

    expect($person->customer_type)->toBe(CustomerType::Person);
    expect($person->displayName())->toBe('Ana Demo');
    expect($company->customer_type)->toBe(CustomerType::Company);
    expect($company->displayName())->toBe('Empresa Demo');
});

test('student must be linked to one person customer and rejects company customer', function () {
    $person = Customer::factory()->create();
    $company = Customer::factory()->company()->create();

    $student = app(CreateStudent::class)->handle([
        'customer_id' => $person->id,
        'notes' => 'Ficha academica ficticia.',
    ]);

    expect($student->customer_id)->toBe($person->id);
    expect($student->displayName())->toBe($person->displayName());

    expect(fn () => app(CreateStudent::class)->handle(['customer_id' => $company->id]))
        ->toThrow(ValidationException::class);

    expect(fn () => app(CreateStudent::class)->handle(['customer_id' => $person->id]))
        ->toThrow(ValidationException::class);
});

test('quote stores billing profile snapshot independent from later profile edits', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    [$customer, $aircraft, $route, $flightType] = customerBillingQuoteFixture();

    $billingProfile = app(SaveBillingProfile::class)->handle($actor, $customer, [
        'profile_type' => 'company',
        'identification_type' => 'demo_ruc',
        'identification_number' => 'PAYER-001',
        'billing_name' => 'Pagadora Demo S.A.',
        'email' => 'pagadora.snapshot@skyvip.test',
        'phone' => '0992000000',
        'address' => 'Direccion pagadora demo',
        'is_active' => true,
        'is_default' => false,
    ]);

    $quote = app(CreateQuote::class)->handle($actor, new QuoteData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        routeId: $route->id,
        billingProfileId: $billingProfile->id,
        flightTypeId: $flightType->id,
        taxPercentage: '0.000',
    ));

    $billingProfile->update(['billing_name' => 'Pagadora Editada S.A.']);

    expect($quote->billing_profile_id)->toBe($billingProfile->id);
    expect($quote->billing_snapshot['billing_name'])->toBe('Pagadora Demo S.A.');
    expect($quote->fresh()->billingProfile->billing_name)->toBe('Pagadora Editada S.A.');
});

/**
 * @return array{0: Customer, 1: Aircraft, 2: Route, 3: FlightType}
 */
function customerBillingQuoteFixture(): array
{
    $customer = Customer::factory()->create();
    $aircraft = Aircraft::factory()->create();
    $route = Route::factory()->create();
    $flightType = FlightType::factory()->create();
    $tariff = TariffVersion::query()->create([
        'name' => 'Tarifario billing provisional',
        'starts_on' => now()->subDay()->toDateString(),
        'currency' => 'USD',
        'is_active' => true,
    ]);

    AircraftHourlyRate::query()->create([
        'tariff_version_id' => $tariff->id,
        'aircraft_id' => $aircraft->id,
        'hourly_rate' => '100.00',
        'minimum_hours' => '0.00',
        'currency' => 'USD',
    ]);

    AircraftRouteEstimate::query()->create([
        'tariff_version_id' => $tariff->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'estimated_flight_minutes' => 60,
        'estimated_hobbs_minutes' => 60,
    ]);

    return [$customer, $aircraft, $route, $flightType];
}
