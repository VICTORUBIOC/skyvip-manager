<?php

use App\Actions\Finance\CalculateDirectFlightMargin;
use App\Actions\Finance\RecordDirectFlightCosts;
use App\Actions\Flights\AdministrativelyCloseFlight;
use App\Actions\Flights\CalculateFlightParameters;
use App\Actions\Flights\OperationallyCloseFlight;
use App\Actions\Flights\RecordFlightParameters;
use App\Enums\Access\RoleName;
use App\Enums\Finance\FinancialCategory;
use App\Enums\Finance\FinancialEntrySource;
use App\Enums\Flights\FlightStatus;
use App\Enums\Quotes\QuoteStatus;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FuelLocation;
use App\Models\Quote;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use Database\Seeders\RolesAndPermissionsSeeder;

test('administrative closure records revenue and direct margin once', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$operations, $management, $flight] = marginReadyFlight(totalAmount: '500.00');

    $operational = app(OperationallyCloseFlight::class)->handle($operations, $flight, 'Cierre operacional con margen.');
    $administrative = app(AdministrativelyCloseFlight::class)->handle($operations, $operational->refresh(), 'Cierre administrativo con margen.');

    $entries = $administrative->financialEntries()->get();

    expect($entries)->toHaveCount(4)
        ->and($entries->firstWhere('source', FinancialEntrySource::RevenueSnapshot)?->category)->toBe(FinancialCategory::Revenue)
        ->and($entries->firstWhere('source', FinancialEntrySource::RevenueSnapshot)?->amount)->toBe('500.00')
        ->and($entries->firstWhere('source', FinancialEntrySource::DirectMargin)?->category)->toBe(FinancialCategory::DirectMargin)
        ->and($entries->firstWhere('source', FinancialEntrySource::DirectMargin)?->amount)->toBe('354.50')
        ->and($entries->firstWhere('source', FinancialEntrySource::DirectMargin)?->snapshot['direct_cost_amount'])->toBe('145.50');

    app(AdministrativelyCloseFlight::class)->handle($operations, $administrative->refresh(), 'Reintento administrativo con margen.');

    expect($flight->financialEntries()->count())->toBe(4);
});

test('direct margin action is idempotent after direct costs exist', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$operations, , $flight] = marginReadyFlight(totalAmount: '200.00');
    $operational = app(OperationallyCloseFlight::class)->handle($operations, $flight, 'Cierre operacional margen directo.');
    app(RecordDirectFlightCosts::class)->handle($operational->refresh());

    $first = app(CalculateDirectFlightMargin::class)->handle($operational->refresh());
    $second = app(CalculateDirectFlightMargin::class)->handle($operational->refresh());

    expect($first)->toHaveCount(2)
        ->and($second)->toHaveCount(2)
        ->and($operational->financialEntries()->where('category', FinancialCategory::DirectMargin->value)->count())->toBe(1)
        ->and($operational->financialEntries()->where('source', FinancialEntrySource::DirectMargin->value)->first()->amount)->toBe('54.50');
});

test('direct margin action skips flights without revenue source', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    [$operations, , $flight] = marginReadyFlight(totalAmount: null);
    $operational = app(OperationallyCloseFlight::class)->handle($operations, $flight, 'Cierre operacional sin ingreso.');
    app(RecordDirectFlightCosts::class)->handle($operational->refresh());

    $entries = app(CalculateDirectFlightMargin::class)->handle($operational->refresh());

    expect($entries)->toHaveCount(0)
        ->and($operational->financialEntries()->where('category', FinancialCategory::DirectMargin->value)->count())->toBe(0);
});

function marginReadyFlight(?string $totalAmount): array
{
    $operations = User::factory()->create();
    $operations->assignRole(RoleName::Operations->value);

    $management = User::factory()->create();
    $management->assignRole(RoleName::Management->value);

    $flight = Flight::factory()->create(['status' => FlightStatus::PostFlight]);

    if ($totalAmount !== null) {
        $quote = Quote::query()->create([
            'customer_id' => $flight->customer_id,
            'aircraft_id' => $flight->aircraft_id,
            'route_id' => $flight->route_id,
            'flight_type_id' => $flight->flight_type_id,
            'status' => QuoteStatus::Converted,
            'quoted_flight_minutes' => 54,
            'base_amount' => $totalAmount,
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'surcharge_amount' => '0.00',
            'total_amount' => $totalAmount,
            'currency' => 'USD',
            'pricing_snapshot' => ['provisional' => true, 'test' => 'direct_margin'],
            'approved_at' => now(),
            'converted_at' => now(),
        ]);

        $flight->forceFill(['quote_id' => $quote->id])->save();
    }

    marginFuelLocation();

    app(RecordFlightParameters::class)->handle($operations, $flight, new FlightParameterData(
        hobbsStart: '120.10',
        hobbsEnd: '121.20',
        flightStart: '80.00',
        flightEnd: '80.90',
        fuelBefore: '60.50',
        fuelAfter: '42.25',
    ));
    app(CalculateFlightParameters::class)->handle($operations, $flight->refresh());
    completeDemoChecklistForFlight($operations, $flight->refresh());

    return [$operations, $management, $flight->refresh()];
}

function marginFuelLocation(): FuelLocation
{
    $airport = Airport::query()->create([
        'code' => 'DFM'.fake()->unique()->numberBetween(100, 999),
        'name' => 'Aeropuerto demo margen directo',
        'city' => 'Demo',
        'country' => 'Ecuador',
        'is_active' => true,
    ]);

    return FuelLocation::query()->create([
        'name' => 'Tanque margen directo '.fake()->unique()->uuid(),
        'airport_id' => $airport->id,
        'is_active' => true,
    ]);
}
