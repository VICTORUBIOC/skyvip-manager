<?php

use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Enums\Quotes\QuoteStatus;
use App\Filament\Pages\QuotesHub;
use App\Models\Aircraft;
use App\Models\AircraftHourlyRate;
use App\Models\AircraftRouteEstimate;
use App\Models\Customer;
use App\Models\FlightType;
use App\Models\Route;
use App\Models\TariffVersion;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

test('quotes hub renders for users with quote access', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Management->value);

    $this->actingAs($user)
        ->get(QuotesHub::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Cotizaciones')
        ->assertSee('Crear cotizacion');
});

test('quotes hub creates sends duplicates dismisses and converts a quote', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole(RoleName::Management->value);

    [$customer, $aircraft, $route, $flightType] = quoteHubFixture();

    Livewire::actingAs($manager)
        ->test(QuotesHub::class)
        ->set('customerId', $customer->id)
        ->set('aircraftId', $aircraft->id)
        ->set('routeId', $route->id)
        ->set('flightTypeId', $flightType->id)
        ->set('discountAmount', '0.00')
        ->set('taxPercentage', '0.000')
        ->call('createQuote')
        ->assertHasNoErrors();

    $quote = $customer->quotes()->firstOrFail();

    expect($quote->status)->toBe(QuoteStatus::Draft);
    expect($quote->total_amount)->toBe('100.00');

    Livewire::actingAs($manager)
        ->test(QuotesHub::class)
        ->call('sendQuote', $quote->id)
        ->call('duplicateQuote', $quote->id)
        ->set('scheduledDepartureAt', '2026-08-02T09:00')
        ->call('convertQuote', $quote->id)
        ->assertHasNoErrors();

    $quote->refresh();

    expect($quote->status)->toBe(QuoteStatus::Converted);
    expect($quote->flight)->not->toBeNull();
    expect($quote->flight->status)->toBe(FlightStatus::PendingAssignment);
    expect($customer->quotes()->where('status', QuoteStatus::Draft->value)->count())->toBe(1);

    $draft = $customer->quotes()->where('status', QuoteStatus::Draft->value)->firstOrFail();

    Livewire::actingAs($manager)
        ->test(QuotesHub::class)
        ->call('dismissQuote', $draft->id, 'Cliente posterga la decision.')
        ->assertHasNoErrors();

    expect($draft->refresh()->status)->toBe(QuoteStatus::Dismissed);
});

/**
 * @return array{0: Customer, 1: Aircraft, 2: Route, 3: FlightType}
 */
function quoteHubFixture(): array
{
    $customer = Customer::factory()->create();
    $aircraft = Aircraft::factory()->create();
    $route = Route::factory()->create();
    $flightType = FlightType::factory()->create();
    $tariff = TariffVersion::query()->create([
        'name' => 'Tarifario hub provisional',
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
