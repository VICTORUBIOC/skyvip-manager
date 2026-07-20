<?php

use App\Actions\Flights\AdministrativelyCloseFlight;
use App\Actions\Flights\OperationallyCloseFlight;
use App\Actions\Flights\RecordFlightParameters;
use App\Actions\Quotes\ConvertQuoteToFlight;
use App\Enums\Access\RoleName;
use App\Enums\Flights\FlightStatus;
use App\Enums\Quotes\QuoteStatus;
use App\Filament\Pages\AlertsHub;
use App\Filament\Pages\ChecklistTemplatesHub;
use App\Filament\Pages\CrewDashboard;
use App\Filament\Pages\CustomersHub;
use App\Filament\Pages\FlightBoard;
use App\Filament\Pages\MaintenanceHub;
use App\Filament\Pages\ManagementDashboard;
use App\Filament\Pages\NewQuote;
use App\Filament\Pages\OperationsDashboard;
use App\Filament\Pages\QuotesHub;
use App\Filament\Pages\StudentsHub;
use App\Models\Aircraft;
use App\Models\AircraftHourlyRate;
use App\Models\AircraftRouteEstimate;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\FlightType;
use App\Models\Quote;
use App\Models\Route as FlightRoute;
use App\Models\TariffVersion;
use App\Models\User;
use App\ValueObjects\Flights\FlightParameterData;
use App\ValueObjects\Quotes\QuoteConversionData;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;

test('role navigation and direct url access match the permission matrix', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $pages = roleQaPages();

    foreach (roleQaExpectedPageAccess() as $roleName => $allowedPages) {
        $user = User::factory()->create();
        $user->assignRole($roleName);
        $this->actingAs($user);

        foreach ($pages as $pageClass) {
            $allowed = in_array($pageClass, $allowedPages, true);

            expect($pageClass::shouldRegisterNavigation())->toBe($allowed);

            $response = $this->get($pageClass::getUrl(panel: 'admin', isAbsolute: false));

            $allowed
                ? $response->assertOk()
                : $response->assertForbidden();
        }
    }
});

test('roles cannot execute restricted business actions directly', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $operations = roleQaUser(RoleName::Operations);
    $pilot = roleQaUser(RoleName::Pilot);
    $maintenance = roleQaUser(RoleName::Maintenance);

    $quote = roleQaConvertibleQuote();
    $completedFlight = Flight::factory()->create(['status' => FlightStatus::PostFlight]);
    $operationallyClosedFlight = Flight::factory()->create(['status' => FlightStatus::OperationallyClosed]);

    expect(fn () => app(ConvertQuoteToFlight::class)->handle($pilot, $quote, new QuoteConversionData))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(OperationallyCloseFlight::class)->handle($pilot, $completedFlight))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(AdministrativelyCloseFlight::class)->handle($maintenance, $operationallyClosedFlight))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(RecordFlightParameters::class)->handle($maintenance, $completedFlight, new FlightParameterData(
        hobbsStart: '10.00',
        hobbsEnd: '11.00',
        flightStart: '5.00',
        flightEnd: '5.80',
        fuelBefore: '20.00',
        fuelAfter: '12.00',
    )))->toThrow(AuthorizationException::class);
});

/**
 * @return array<class-string>
 */
function roleQaPages(): array
{
    return [
        OperationsDashboard::class,
        ManagementDashboard::class,
        CrewDashboard::class,
        FlightBoard::class,
        CustomersHub::class,
        QuotesHub::class,
        NewQuote::class,
        StudentsHub::class,
        MaintenanceHub::class,
        AlertsHub::class,
        ChecklistTemplatesHub::class,
    ];
}

/**
 * @return array<string, array<class-string>>
 */
function roleQaExpectedPageAccess(): array
{
    return [
        RoleName::Administrator->value => roleQaPages(),
        RoleName::Management->value => [
            OperationsDashboard::class,
            ManagementDashboard::class,
            FlightBoard::class,
            CustomersHub::class,
            QuotesHub::class,
            NewQuote::class,
            AlertsHub::class,
            ChecklistTemplatesHub::class,
        ],
        RoleName::Operations->value => [
            OperationsDashboard::class,
            FlightBoard::class,
            CustomersHub::class,
            QuotesHub::class,
            NewQuote::class,
            AlertsHub::class,
            ChecklistTemplatesHub::class,
        ],
        RoleName::Pilot->value => [
            CrewDashboard::class,
            FlightBoard::class,
            AlertsHub::class,
        ],
        RoleName::Instructor->value => [
            CrewDashboard::class,
            FlightBoard::class,
            StudentsHub::class,
            AlertsHub::class,
        ],
        RoleName::Maintenance->value => [
            FlightBoard::class,
            MaintenanceHub::class,
            AlertsHub::class,
            ChecklistTemplatesHub::class,
        ],
    ];
}

function roleQaUser(RoleName $roleName): User
{
    $user = User::factory()->create();
    $user->assignRole($roleName->value);

    return $user;
}

function roleQaConvertibleQuote(): Quote
{
    $customer = Customer::factory()->create();
    $aircraft = Aircraft::factory()->create();
    $route = FlightRoute::factory()->create();
    $flightType = FlightType::factory()->create();
    $tariff = TariffVersion::query()->create([
        'name' => 'Tarifario permisos QA',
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

    return Quote::query()->create([
        'customer_id' => $customer->id,
        'tariff_version_id' => $tariff->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'flight_type_id' => $flightType->id,
        'status' => QuoteStatus::Sent,
        'quoted_flight_minutes' => 60,
        'quoted_hobbs_minutes' => 60,
        'base_amount' => '100.00',
        'discount_amount' => '0.00',
        'tax_amount' => '0.00',
        'surcharge_amount' => '0.00',
        'total_amount' => '100.00',
        'currency' => 'USD',
        'pricing_snapshot' => ['provisional' => true],
    ]);
}
