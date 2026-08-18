<?php

use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Enums\Quotes\QuoteStatus;
use App\Filament\Pages\EditQuote;
use App\Filament\Pages\NewQuote;
use App\Filament\Pages\QuoteDetail;
use App\Filament\Pages\QuotesHub;
use App\Models\Aircraft;
use App\Models\AircraftHourlyRate;
use App\Models\AircraftRouteEstimate;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\FlightType;
use App\Models\Quote;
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
        ->assertSee('Nueva cotizacion');
});

test('new quote wizard creates sent quotes and hub duplicates dismisses and converts', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole(RoleName::Management->value);

    [$customer, $aircraft, $route, $flightType] = quoteHubFixture();

    Livewire::actingAs($manager)
        ->test(NewQuote::class)
        ->set('customerId', $customer->id)
        ->set('flightTypeId', $flightType->id)
        ->set('passengerCount', 2)
        ->set('routeId', $route->id)
        ->set('aircraftId', $aircraft->id)
        ->set('discountAmount', '0.00')
        ->set('taxPercentage', '0.000')
        ->call('saveSent')
        ->assertHasNoErrors();

    $quote = $customer->quotes()->firstOrFail();

    expect($quote->status)->toBe(QuoteStatus::Sent);
    expect($quote->total_amount)->toBe('100.00');

    Livewire::actingAs($manager)
        ->test(QuotesHub::class)
        ->call('duplicateQuote', $quote->id)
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

test('quotes can be viewed and draft quotes can be edited from dedicated pages', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole(RoleName::Management->value);

    [$customer, $aircraft, $route, $flightType] = quoteHubFixture();

    Livewire::actingAs($manager)
        ->test(NewQuote::class)
        ->set('customerId', $customer->id)
        ->set('flightTypeId', $flightType->id)
        ->set('routeId', $route->id)
        ->set('aircraftId', $aircraft->id)
        ->set('discountAmount', '0.00')
        ->set('taxPercentage', '0.000')
        ->call('saveDraft')
        ->assertHasNoErrors();

    $quote = $customer->quotes()->firstOrFail();

    $this->actingAs($manager)
        ->get(QuoteDetail::getUrl(['record' => $quote->id], panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Cotizacion #'.$quote->id);

    Livewire::actingAs($manager)
        ->test(EditQuote::class, ['record' => $quote->id])
        ->set('discountAmount', '5.00')
        ->call('saveDraft')
        ->assertHasNoErrors();

    expect($quote->refresh()->discount_amount)->toBe('5.00');

    $quote->forceFill(['status' => QuoteStatus::Sent])->save();

    $this->actingAs($manager)
        ->get(EditQuote::getUrl(['record' => $quote->id], panel: 'admin', isAbsolute: false))
        ->assertForbidden();
});

test('quote row actions follow the allowed state matrix', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole(RoleName::Management->value);

    [$customer, $aircraft, $route, $flightType] = quoteHubFixture();

    $draft = quoteForState($customer, $aircraft, $route, $flightType, QuoteStatus::Draft);
    $sent = quoteForState($customer, $aircraft, $route, $flightType, QuoteStatus::Sent);
    $dismissed = quoteForState($customer, $aircraft, $route, $flightType, QuoteStatus::Dismissed);
    $converted = quoteForState($customer, $aircraft, $route, $flightType, QuoteStatus::Converted);

    Flight::factory()->create([
        'quote_id' => $converted->id,
        'customer_id' => $customer->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'status' => FlightStatus::PendingAssignment,
    ]);
    $converted->load('flight');

    $component = Livewire::actingAs($manager)->test(QuotesHub::class);

    expect($component->instance()->visibleQuoteActions($draft))->toBe([
        'view',
        'edit',
        'duplicate',
        'send',
        'dismiss',
        'convert',
        'generate_commercial_pdf',
    ]);
    expect($component->instance()->visibleQuoteActions($sent))->toBe([
        'view',
        'duplicate',
        'dismiss',
        'convert',
        'generate_commercial_pdf',
    ]);
    expect($component->instance()->visibleQuoteActions($dismissed))->toBe([
        'view',
        'duplicate',
        'generate_commercial_pdf',
    ]);
    expect($component->instance()->visibleQuoteActions($converted))->toBe([
        'view',
        'duplicate',
        'generate_commercial_pdf',
        'manage_flight',
    ]);
});

test('new quote wizard shows calculation summary and disables incomplete steps', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole(RoleName::Management->value);

    [$customer, $aircraft, $route, $flightType] = quoteHubFixture();

    Livewire::actingAs($manager)
        ->test(NewQuote::class)
        ->assertSee('Resumen')
        ->assertSet('step', 1)
        ->assertSet('customerId', null)
        ->set('customerId', $customer->id)
        ->set('flightTypeId', $flightType->id)
        ->call('nextStep')
        ->assertSet('step', 2)
        ->set('routeId', $route->id)
        ->set('aircraftId', $aircraft->id)
        ->call('nextStep')
        ->assertSet('step', 3)
        ->assertSee('100.00')
        ->assertSee('Total');
});

test('new quote wizard requires at least one passenger', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole(RoleName::Management->value);

    [$customer, $aircraft, $route, $flightType] = quoteHubFixture();

    Livewire::actingAs($manager)
        ->test(NewQuote::class)
        ->set('customerId', $customer->id)
        ->set('flightTypeId', $flightType->id)
        ->set('passengerCount', 0)
        ->set('routeId', $route->id)
        ->set('aircraftId', $aircraft->id)
        ->call('nextStep')
        ->assertSet('step', 1)
        ->assertHasErrors(['passengerCount']);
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

function quoteForState(Customer $customer, Aircraft $aircraft, Route $route, FlightType $flightType, QuoteStatus $status): Quote
{
    return Quote::query()->create([
        'customer_id' => $customer->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'status' => $status,
        'quoted_flight_minutes' => 60,
        'base_amount' => '100.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'surcharge_amount' => '0.00',
        'total_amount' => '100.00',
        'currency' => 'USD',
    ]);
}
