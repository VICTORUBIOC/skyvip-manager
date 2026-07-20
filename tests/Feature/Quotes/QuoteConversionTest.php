<?php

use App\Actions\Checklists\CreateChecklistTemplate;
use App\Actions\Quotes\ChangeQuoteStatus;
use App\Actions\Quotes\ConvertQuoteToFlight;
use App\Actions\Quotes\CreateQuote;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Enums\Quotes\QuoteStatus;
use App\Exceptions\FlightConflictException;
use App\Models\Aircraft;
use App\Models\AircraftHourlyRate;
use App\Models\AircraftRouteEstimate;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\FlightType;
use App\Models\Route;
use App\Models\TariffVersion;
use App\Models\User;
use App\ValueObjects\Checklists\ChecklistTemplateData;
use App\ValueObjects\Checklists\ChecklistTemplateItemData;
use App\ValueObjects\Quotes\QuoteConversionData;
use App\ValueObjects\Quotes\QuoteData;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;

test('sent quotes can be converted to pending assignment flights once', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole(RoleName::Management->value);

    $operations = User::factory()->create();
    $operations->assignRole(RoleName::Operations->value);

    $quote = sentConversionQuote($manager);
    quoteConversionChecklistTemplate($quote);

    $flight = app(ConvertQuoteToFlight::class)->handle($operations, $quote, new QuoteConversionData(
        scheduledDepartureAt: CarbonImmutable::parse('2026-08-01 09:00:00', 'America/Guayaquil'),
        scheduledArrivalAt: CarbonImmutable::parse('2026-08-01 10:15:00', 'America/Guayaquil'),
        passengerCount: 2,
        dispatchNotes: 'Vuelo creado desde prueba de conversion.',
    ));

    expect($flight->status)->toBe(FlightStatus::PendingAssignment);
    expect($flight->quote_id)->toBe($quote->id);
    expect($flight->customer_id)->toBe($quote->customer_id);
    expect($flight->aircraft_id)->toBe($quote->aircraft_id);
    expect($flight->route_id)->toBe($quote->route_id);
    expect($flight->flight_type_id)->toBe($quote->flight_type_id);
    expect($flight->statusHistory)->toHaveCount(1);
    expect($flight->statusHistory->first()->to_status)->toBe(FlightStatus::PendingAssignment);
    expect($flight->checklists()->count())->toBe(1);

    $quote->refresh();

    expect($quote->status)->toBe(QuoteStatus::Converted);
    expect($quote->approved_at)->not->toBeNull();
    expect($quote->converted_at)->not->toBeNull();

    $this->assertDatabaseHas('quote_status_history', [
        'quote_id' => $quote->id,
        'from_status' => QuoteStatus::Sent->value,
        'to_status' => QuoteStatus::Converted->value,
        'changed_by_user_id' => $operations->id,
    ]);

    $sameFlight = app(ConvertQuoteToFlight::class)->handle($operations, $quote->refresh(), new QuoteConversionData(
        scheduledDepartureAt: CarbonImmutable::parse('2026-08-01 12:00:00', 'America/Guayaquil'),
    ));

    expect($sameFlight->id)->toBe($flight->id);
    expect($quote->refresh()->statusHistory()->where('to_status', QuoteStatus::Converted->value)->count())->toBe(1);
    expect($quote->flight()->count())->toBe(1);
});

test('dismissed quotes cannot be converted to flights', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $operations = User::factory()->create();
    $operations->assignRole(RoleName::Operations->value);

    [$customer, $aircraft, $route, $flightType] = quoteConversionFixture();

    $quote = app(CreateQuote::class)->handle($operations, new QuoteData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        routeId: $route->id,
        flightTypeId: $flightType->id,
    ));

    app(ChangeQuoteStatus::class)->handle(
        actor: $operations,
        quote: $quote,
        toStatus: QuoteStatus::Dismissed,
        notes: 'Cliente no continua.',
    );

    app(ConvertQuoteToFlight::class)->handle($operations, $quote->refresh(), new QuoteConversionData(
        scheduledDepartureAt: CarbonImmutable::parse('2026-08-01 09:00:00', 'America/Guayaquil'),
    ));
})->throws(AuthorizationException::class);

test('conversion reuses an existing flight when quote status is stale', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole(RoleName::Management->value);

    $operations = User::factory()->create();
    $operations->assignRole(RoleName::Operations->value);

    $quote = sentConversionQuote($manager);

    $existingFlight = Flight::factory()->create([
        'quote_id' => $quote->id,
        'customer_id' => $quote->customer_id,
        'aircraft_id' => $quote->aircraft_id,
        'route_id' => $quote->route_id,
        'flight_type_id' => $quote->flight_type_id,
        'status' => FlightStatus::PendingAssignment,
        'scheduled_departure_at' => '2026-08-01 14:00:00',
        'scheduled_arrival_at' => '2026-08-01 15:00:00',
    ]);

    $flight = app(ConvertQuoteToFlight::class)->handle($operations, $quote->refresh(), new QuoteConversionData(
        scheduledDepartureAt: CarbonImmutable::parse('2026-08-01 09:30:00', 'America/Guayaquil'),
        scheduledArrivalAt: CarbonImmutable::parse('2026-08-01 10:30:00', 'America/Guayaquil'),
    ));

    expect($flight->id)->toBe($existingFlight->id);
    expect($quote->refresh()->status)->toBe(QuoteStatus::Converted);
    expect(Flight::where('quote_id', $quote->id)->count())->toBe(1);
    expect($quote->statusHistory()->where('to_status', QuoteStatus::Converted->value)->count())->toBe(1);
});

test('conversion conflict prevents flight creation and leaves quote unchanged', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole(RoleName::Management->value);

    $operations = User::factory()->create();
    $operations->assignRole(RoleName::Operations->value);

    $quote = sentConversionQuote($manager);

    Flight::factory()->create([
        'customer_id' => $quote->customer_id,
        'aircraft_id' => $quote->aircraft_id,
        'route_id' => $quote->route_id,
        'flight_type_id' => $quote->flight_type_id,
        'status' => FlightStatus::Scheduled,
        'scheduled_departure_at' => '2026-08-01 14:00:00',
        'scheduled_arrival_at' => '2026-08-01 15:00:00',
    ]);

    expect(fn () => app(ConvertQuoteToFlight::class)->handle($operations, $quote, new QuoteConversionData(
        scheduledDepartureAt: CarbonImmutable::parse('2026-08-01 09:30:00', 'America/Guayaquil'),
        scheduledArrivalAt: CarbonImmutable::parse('2026-08-01 10:30:00', 'America/Guayaquil'),
        passengerCount: 2,
    )))->toThrow(FlightConflictException::class);

    expect($quote->refresh()->status)->toBe(QuoteStatus::Sent);
    expect($quote->approved_at)->toBeNull();
    expect($quote->converted_at)->toBeNull();
    expect($quote->flight()->exists())->toBeFalse();
    expect($quote->statusHistory()->where('to_status', QuoteStatus::Converted->value)->count())->toBe(0);
});

function sentConversionQuote(User $manager)
{
    [$customer, $aircraft, $route, $flightType] = quoteConversionFixture();

    $quote = app(CreateQuote::class)->handle($manager, new QuoteData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        routeId: $route->id,
        flightTypeId: $flightType->id,
    ));

    return app(ChangeQuoteStatus::class)->handle(
        actor: $manager,
        quote: $quote,
        toStatus: QuoteStatus::Sent,
        notes: 'Enviada para conversion demo.',
    );
}

/**
 * @return array{0: Customer, 1: Aircraft, 2: Route, 3: FlightType}
 */
function quoteConversionFixture(): array
{
    $customer = Customer::factory()->create();
    $aircraft = Aircraft::factory()->create();
    $route = Route::factory()->create();
    $flightType = FlightType::factory()->create();
    $tariff = TariffVersion::query()->create([
        'name' => 'Tarifario conversion provisional',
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
    ]);

    return [$customer, $aircraft, $route, $flightType];
}

function quoteConversionChecklistTemplate($quote): void
{
    app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist conversion demo',
        phase: 'preflight',
        version: 1,
        aircraftModelId: $quote->aircraft->aircraft_model_id,
        flightTypeId: $quote->flight_type_id,
        items: [new ChecklistTemplateItemData(label: 'Item conversion demo')],
    ));
}
