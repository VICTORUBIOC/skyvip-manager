<?php

use App\Actions\Quotes\ApproveQuote;
use App\Actions\Quotes\ChangeQuoteStatus;
use App\Actions\Quotes\CreateQuote;
use App\Enums\Access\PermissionName;
use App\Enums\Access\RoleName;
use App\Enums\Quotes\QuoteStatus;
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
use Illuminate\Auth\Access\AuthorizationException;

test('management can send and approve quotes with status history', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole(RoleName::Management->value);

    $quote = statusQuote($manager);

    $sent = app(ChangeQuoteStatus::class)->handle(
        actor: $manager,
        quote: $quote,
        toStatus: QuoteStatus::Sent,
        notes: 'Enviada al cliente demo.',
    );

    expect($sent->status)->toBe(QuoteStatus::Sent);
    expect($sent->statusHistory)->toHaveCount(1);
    expect($sent->statusHistory->first()->from_status)->toBe(QuoteStatus::Draft);
    expect($sent->statusHistory->first()->to_status)->toBe(QuoteStatus::Sent);

    $approved = app(ApproveQuote::class)->handle(
        actor: $manager,
        quote: $sent,
        notes: 'Aprobacion demo.',
    );

    expect($approved->status)->toBe(QuoteStatus::Approved);
    expect($approved->approved_at)->not->toBeNull();
    expect($approved->statusHistory)->toHaveCount(2);

    $this->assertDatabaseHas('quote_status_history', [
        'quote_id' => $approved->id,
        'from_status' => QuoteStatus::Sent->value,
        'to_status' => QuoteStatus::Approved->value,
        'changed_by_user_id' => $manager->id,
        'notes' => 'Aprobacion demo.',
    ]);
});

test('operations can change status but cannot approve quotes', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $operations = User::factory()->create();
    $operations->assignRole(RoleName::Operations->value);

    expect($operations->can(PermissionName::ChangeQuoteStatus->value))->toBeTrue();
    expect($operations->can(PermissionName::ApproveQuotes->value))->toBeFalse();

    $quote = statusQuote($operations);

    app(ApproveQuote::class)->handle($operations, $quote);
})->throws(AuthorizationException::class);

test('quote status workflow rejects invalid transitions', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole(RoleName::Management->value);

    $quote = statusQuote($manager);

    app(ChangeQuoteStatus::class)->handle(
        actor: $manager,
        quote: $quote,
        toStatus: QuoteStatus::Rejected,
    );
})->throws(InvalidArgumentException::class, 'Quote transition [draft -> rejected] is not allowed.');

function statusQuote(User $actor)
{
    [$customer, $aircraft, $route, $flightType] = quoteStatusFixture();

    return app(CreateQuote::class)->handle($actor, new QuoteData(
        customerId: $customer->id,
        aircraftId: $aircraft->id,
        routeId: $route->id,
        flightTypeId: $flightType->id,
    ));
}

/**
 * @return array{0: Customer, 1: Aircraft, 2: Route, 3: FlightType}
 */
function quoteStatusFixture(): array
{
    $customer = Customer::factory()->create();
    $aircraft = Aircraft::factory()->create();
    $route = Route::factory()->create();
    $flightType = FlightType::factory()->create();
    $tariff = TariffVersion::query()->create([
        'name' => 'Tarifario estados provisional',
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
