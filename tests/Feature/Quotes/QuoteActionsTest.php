<?php

use App\Actions\Quotes\CreateQuote;
use App\Actions\Quotes\DuplicateQuote;
use App\Actions\Quotes\GenerateQuotePdf;
use App\Actions\Quotes\UpdateQuote;
use App\Enums\Access\RoleName;
use App\Enums\Quotes\QuoteDocumentType;
use App\Enums\Quotes\QuoteStatus;
use App\Models\Aircraft;
use App\Models\AircraftHourlyRate;
use App\Models\AircraftRouteEstimate;
use App\Models\Customer;
use App\Models\FlightType;
use App\Models\Quote;
use App\Models\Route;
use App\Models\TariffSurcharge;
use App\Models\TariffVersion;
use App\Models\User;
use App\ValueObjects\Quotes\QuoteData;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;

test('authorized users can create draft quotes with pricing snapshot and charges', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    [$customer, $aircraft, $route, $flightType] = quoteActionFixture();

    $quote = app(CreateQuote::class)->handle($actor, new QuoteData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        routeId: $route->id,
        flightTypeId: $flightType->id,
        discountAmount: '5.00',
        taxPercentage: '10.000',
        notes: 'Cotizacion demo inicial.',
    ));

    expect($quote->status)->toBe(QuoteStatus::Draft);
    expect($quote->base_amount)->toBe('100.00');
    expect($quote->discount_amount)->toBe('5.00');
    expect($quote->surcharge_amount)->toBe('12.00');
    expect($quote->tax_amount)->toBe('10.70');
    expect($quote->total_amount)->toBe('117.70');
    expect($quote->pricing_snapshot)->toHaveKeys(['rate', 'time', 'payment_method', 'tax', 'surcharges']);
    expect($quote->charges)->toHaveCount(1);

    $this->assertDatabaseHas('quote_charges', [
        'quote_id' => $quote->id,
        'code' => 'OPS-DEMO',
        'amount' => '12.00',
    ]);
});

test('authorized users can update draft quotes and replace recalculated charges', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    [$customer, $aircraft, $route, $flightType] = quoteActionFixture();

    $quote = app(CreateQuote::class)->handle($actor, new QuoteData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        routeId: $route->id,
        flightTypeId: $flightType->id,
    ));

    expect($quote->charges)->toHaveCount(1);

    $updated = app(UpdateQuote::class)->handle($actor, $quote, new QuoteData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        routeId: $route->id,
        flightTypeId: $flightType->id,
        flightMinutes: 30,
        hobbsMinutes: 36,
        surchargeCodes: [],
        notes: 'Cotizacion demo ajustada.',
    ));

    expect($updated->quoted_flight_minutes)->toBe(30);
    expect($updated->quoted_hobbs_minutes)->toBe(36);
    expect($updated->base_amount)->toBe('50.00');
    expect($updated->surcharge_amount)->toBe('0.00');
    expect($updated->total_amount)->toBe('50.00');
    expect($updated->charges)->toHaveCount(0);
    expect($updated->notes)->toBe('Cotizacion demo ajustada.');
});

test('sent quotes cannot be edited by quote update action', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    [$customer, $aircraft, $route, $flightType] = quoteActionFixture();

    $quote = app(CreateQuote::class)->handle($actor, new QuoteData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        routeId: $route->id,
        flightTypeId: $flightType->id,
    ));

    $quote->forceFill(['status' => QuoteStatus::Sent])->save();

    app(UpdateQuote::class)->handle($actor, $quote->refresh(), new QuoteData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        routeId: $route->id,
        flightTypeId: $flightType->id,
    ));
})->throws(AuthorizationException::class);

test('quotes can be duplicated into a new draft without history or flight links', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Operations->value);

    [$customer, $aircraft, $route, $flightType] = quoteActionFixture();

    $quote = app(CreateQuote::class)->handle($actor, new QuoteData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        routeId: $route->id,
        flightTypeId: $flightType->id,
        discountAmount: '5.00',
        taxPercentage: '10.000',
    ));

    $quote->statusHistory()->create([
        'from_status' => QuoteStatus::Draft,
        'to_status' => QuoteStatus::Sent,
        'changed_by_user_id' => $actor->id,
        'notes' => 'Historial original.',
    ]);

    $duplicate = app(DuplicateQuote::class)->handle($actor, $quote);

    expect($duplicate->id)->not->toBe($quote->id);
    expect($duplicate->status)->toBe(QuoteStatus::Draft);
    expect($duplicate->charges)->toHaveCount(1);
    expect($duplicate->statusHistory)->toHaveCount(0);
    expect($duplicate->flight)->toBeNull();
    expect($duplicate->total_amount)->toBe($quote->total_amount);
});

test('quote pdf generation reports missing required commercial data', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Management->value);

    [$customer, $aircraft, $route, $flightType] = quoteActionFixture();

    $quote = Quote::query()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'status' => QuoteStatus::Draft,
        'passenger_count' => 0,
        'quoted_flight_minutes' => 60,
        'base_amount' => '100.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'surcharge_amount' => '0.00',
        'total_amount' => '100.00',
        'currency' => 'USD',
        'pricing_snapshot' => ['rate' => ['amount' => '100.00']],
        'billing_snapshot' => null,
    ]);

    app(GenerateQuotePdf::class)->handle($actor, $quote, QuoteDocumentType::Commercial);
})->throws(InvalidArgumentException::class, 'Falta en la cotización: cantidad de pasajeros, datos de facturación.');

test('quote pdf generation stores a commercial document when data is complete', function () {
    Storage::fake('local');

    $this->seed(RolesAndPermissionsSeeder::class);

    $actor = User::factory()->create();
    $actor->assignRole(RoleName::Management->value);

    [$customer, $aircraft, $route, $flightType] = quoteActionFixture();

    $quote = app(CreateQuote::class)->handle($actor, new QuoteData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        routeId: $route->id,
        flightTypeId: $flightType->id,
        passengerCount: 1,
    ));

    $document = app(GenerateQuotePdf::class)->handle($actor, $quote, QuoteDocumentType::Commercial);

    Storage::disk('local')->assertExists($document->path);

    expect($document->type)->toBe(QuoteDocumentType::Commercial->value)
        ->and($document->version)->toBe(1)
        ->and($document->is_current)->toBeTrue()
        ->and($document->snapshot)->toHaveKey('pricing');
});

/**
 * @return array{0: Customer, 1: Aircraft, 2: Route, 3: FlightType}
 */
function quoteActionFixture(): array
{
    $customer = Customer::factory()->create();
    $aircraft = Aircraft::factory()->create();
    $route = Route::factory()->create();
    $flightType = FlightType::factory()->create();
    $tariff = TariffVersion::query()->create([
        'name' => 'Tarifario actions provisional',
        'starts_on' => now()->subDay()->toDateString(),
        'currency' => 'USD',
        'is_active' => true,
        'notes' => 'Tarifario ficticio para pruebas.',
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
        'estimated_hobbs_minutes' => 72,
    ]);

    TariffSurcharge::query()->create([
        'tariff_version_id' => $tariff->id,
        'code' => 'OPS-DEMO',
        'name' => 'Recargo operacional demo',
        'amount' => '12.00',
        'is_active' => true,
    ]);

    return [$customer, $aircraft, $route, $flightType];
}
