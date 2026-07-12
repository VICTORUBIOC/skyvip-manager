<?php

use App\Models\Aircraft;
use App\Models\AircraftHourlyRate;
use App\Models\AircraftRouteEstimate;
use App\Models\Route;
use App\Models\TariffPaymentMethod;
use App\Models\TariffSurcharge;
use App\Models\TariffVersion;
use App\Services\Pricing\QuotePricingService;
use App\ValueObjects\Pricing\QuotePricingInput;
use Database\Seeders\TariffDataSeeder;

test('quote pricing calculates aircraft route time discount tax surcharges and snapshot', function () {
    [$aircraft, $route, $tariff] = pricingFixture();

    AircraftHourlyRate::query()->create([
        'tariff_version_id' => $tariff->id,
        'aircraft_id' => $aircraft->id,
        'hourly_rate' => '120.00',
        'minimum_hours' => '0.00',
        'currency' => 'USD',
    ]);

    AircraftRouteEstimate::query()->create([
        'tariff_version_id' => $tariff->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'estimated_flight_minutes' => 75,
        'estimated_hobbs_minutes' => 90,
    ]);

    TariffSurcharge::query()->create([
        'tariff_version_id' => $tariff->id,
        'code' => 'FBO-DEMO',
        'name' => 'FBO demo provisional',
        'amount' => '10.00',
        'percentage' => '5.000',
        'is_active' => true,
        'notes' => 'Recargo ficticio para prueba.',
    ]);

    $price = app(QuotePricingService::class)->calculate(new QuotePricingInput(
        aircraftId: $aircraft->id,
        routeId: $route->id,
        paymentMethod: 'transfer',
        discountAmount: '15.00',
        taxPercentage: '12.000',
    ));

    expect($price->flightMinutes)->toBe(75);
    expect($price->hobbsMinutes)->toBe(90);
    expect($price->baseAmount)->toBe('150.00');
    expect($price->discountAmount)->toBe('15.00');
    expect($price->surchargeAmount)->toBe('16.75');
    expect($price->taxAmount)->toBe('18.21');
    expect($price->totalAmount)->toBe('169.96');
    expect($price->charges)->toHaveCount(1);
    expect($price->quoteAttributes())->toMatchArray([
        'tariff_version_id' => $tariff->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'quoted_flight_minutes' => 75,
        'quoted_hobbs_minutes' => 90,
        'base_amount' => '150.00',
        'discount_amount' => '15.00',
        'tax_amount' => '18.21',
        'surcharge_amount' => '16.75',
        'total_amount' => '169.96',
        'currency' => 'USD',
    ]);
    expect($price->snapshot)->toHaveKeys(['rate', 'time', 'payment_method', 'discount', 'tax', 'surcharges']);
    expect($price->snapshot['provisional'])->toBeTrue();
});

test('quote pricing supports configured payment method adjustments and selected time', function () {
    [$aircraft, $route, $tariff] = pricingFixture();

    config()->set('skyvip.pricing.payment_methods.card', [
        'label' => 'Tarjeta demo',
        'adjustment_amount' => '0.00',
        'adjustment_percentage' => '3.000',
    ]);

    AircraftHourlyRate::query()->create([
        'tariff_version_id' => $tariff->id,
        'aircraft_id' => $aircraft->id,
        'hourly_rate' => '120.00',
        'minimum_hours' => '0.00',
        'currency' => 'USD',
    ]);

    AircraftRouteEstimate::query()->create([
        'tariff_version_id' => $tariff->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'estimated_flight_minutes' => 75,
        'estimated_hobbs_minutes' => 90,
    ]);

    $price = app(QuotePricingService::class)->calculate(new QuotePricingInput(
        aircraftId: $aircraft->id,
        routeId: $route->id,
        flightMinutes: 30,
        hobbsMinutes: 36,
        paymentMethod: 'card',
        surchargeCodes: [],
    ));

    expect($price->baseAmount)->toBe('60.00');
    expect($price->surchargeAmount)->toBe('1.80');
    expect($price->totalAmount)->toBe('61.80');
    expect($price->charges[0])->toMatchArray([
        'code' => 'PAYMENT-CARD',
        'category' => 'payment_method',
        'amount' => '1.80',
    ]);
});

test('quote pricing matches normalized Seneca and Cessna tariff spreadsheet cases', function () {
    $this->seed(TariffDataSeeder::class);

    /** @var array<string, mixed> $tariffData */
    $tariffData = require database_path('seeders/data/tarifario_skyvip.php');
    $tariff = TariffVersion::query()->where('name', $tariffData['tariff_version']['name'])->firstOrFail();

    expect(Route::query()->where('notes', 'like', '%tarifario Excel%')->count())->toBe(21);
    expect(AircraftRouteEstimate::query()->where('tariff_version_id', $tariff->id)->count())->toBe(30);
    expect(AircraftHourlyRate::query()->where('tariff_version_id', $tariff->id)->count())->toBe(2);
    expect(TariffPaymentMethod::query()->where('tariff_version_id', $tariff->id)->count())->toBe(3);

    $fbo = TariffSurcharge::query()
        ->where('tariff_version_id', $tariff->id)
        ->where('code', 'FBO-GYE-UIO')
        ->firstOrFail();

    expect($fbo->amount)->toBe('600.00');
    expect($fbo->is_active)->toBeFalse();

    foreach ($tariffData['test_cases'] as $case) {
        $aircraft = Aircraft::query()->where('registration', $case['aircraft_registration'])->firstOrFail();
        $route = Route::query()->where('name', $case['route_name'])->firstOrFail();

        $price = app(QuotePricingService::class)->calculate(new QuotePricingInput(
            aircraftId: $aircraft->id,
            routeId: $route->id,
            tariffVersionId: $tariff->id,
            paymentMethod: $case['payment_method'],
            taxPercentage: $tariffData['tax_percentage'],
        ));

        expect($price->baseAmount)->toBe($case['base_amount']);
        expect($price->discountAmount)->toBe($case['discount_amount']);
        expect($price->taxAmount)->toBe($case['tax_amount']);
        expect($price->totalAmount)->toBe($case['total_amount']);
        expect($price->snapshot['payment_method']['code'])->toBe($case['payment_method']);
        expect($price->snapshot['tax']['percentage'])->toBe($tariffData['tax_percentage']);
    }

    $defaultTaxCase = $tariffData['test_cases'][0];
    $aircraft = Aircraft::query()->where('registration', $defaultTaxCase['aircraft_registration'])->firstOrFail();
    $route = Route::query()->where('name', $defaultTaxCase['route_name'])->firstOrFail();

    $price = app(QuotePricingService::class)->calculate(new QuotePricingInput(
        aircraftId: $aircraft->id,
        routeId: $route->id,
        tariffVersionId: $tariff->id,
        paymentMethod: $defaultTaxCase['payment_method'],
    ));

    expect($price->taxAmount)->toBe($defaultTaxCase['tax_amount']);
});

test('quote pricing fails when aircraft rate is missing', function () {
    [$aircraft, $route, $tariff] = pricingFixture();

    AircraftRouteEstimate::query()->create([
        'tariff_version_id' => $tariff->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'estimated_flight_minutes' => 60,
    ]);

    app(QuotePricingService::class)->calculate(new QuotePricingInput(
        aircraftId: $aircraft->id,
        routeId: $route->id,
    ));
})->throws(RuntimeException::class, 'No hourly rate is configured for the selected aircraft.');

/**
 * @return array{0: Aircraft, 1: Route, 2: TariffVersion}
 */
function pricingFixture(): array
{
    return [
        Aircraft::factory()->create(),
        Route::factory()->create(),
        TariffVersion::query()->create([
            'name' => 'Tarifario prueba provisional',
            'starts_on' => now()->subDay()->toDateString(),
            'currency' => 'USD',
            'is_active' => true,
            'notes' => 'Tarifario ficticio para pruebas.',
        ]),
    ];
}
