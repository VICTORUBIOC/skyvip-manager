<?php

use App\Actions\Checklists\CreateChecklistTemplate;
use App\Actions\Checklists\GenerateFlightChecklist;
use App\Actions\Flights\ChangeFlightStatus;
use App\Enums\Access\RoleName;
use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertSource;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Checklists\ChecklistStatus;
use App\Enums\Finance\FinancialCategory;
use App\Enums\Flights\FlightStatus;
use App\Enums\Fuel\FuelMovementType;
use App\Enums\Maintenance\MaintenanceCounterBasis;
use App\Enums\Maintenance\MaintenanceEventStatus;
use App\Enums\Quotes\QuoteStatus;
use App\Filament\Pages\FlightBoard;
use App\Filament\Pages\FlightDetail;
use App\Filament\Pages\ManagementDashboard;
use App\Filament\Pages\NewQuote;
use App\Filament\Pages\OperationsDashboard;
use App\Filament\Pages\QuotesHub;
use App\Models\Aircraft;
use App\Models\AircraftHourlyRate;
use App\Models\AircraftRouteEstimate;
use App\Models\Alert;
use App\Models\ChecklistTemplate;
use App\Models\Customer;
use App\Models\FlightFinancialEntry;
use App\Models\FlightType;
use App\Models\FuelLocation;
use App\Models\FuelMovement;
use App\Models\MaintenanceEvent;
use App\Models\MaintenanceRule;
use App\Models\Pilot;
use App\Models\Quote;
use App\Models\Route as FlightRoute;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentFlightCredit;
use App\Models\StudentProgram;
use App\Models\TariffVersion;
use App\Models\User;
use App\ValueObjects\Checklists\ChecklistTemplateData;
use App\ValueObjects\Checklists\ChecklistTemplateItemData;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;
use Livewire\Volt\Volt as LivewireVolt;

test('main demo flow reaches administrative closure and updates derived modules', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $fixture = mainDemoFlowFixture();
    $manager = $fixture['manager'];
    $operations = $fixture['operations'];
    $pilotUser = $fixture['pilotUser'];
    $departure = CarbonImmutable::now('America/Guayaquil')->addHour()->setSecond(0);
    $arrival = $departure->addMinutes(70);

    LivewireVolt::test('auth.login')
        ->set('email', $manager->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('filament.admin.pages.dashboard', absolute: false));

    $this->assertAuthenticatedAs($manager);

    $this->actingAs($manager)
        ->get(OperationsDashboard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Operaciones')
        ->assertSee('Vuelos programados hoy');

    $this->actingAs($manager)
        ->get(NewQuote::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Nueva cotizacion')
        ->assertSee('Cliente y servicio');

    Livewire::actingAs($manager)
        ->test(NewQuote::class)
        ->set('customerId', $fixture['customer']->id)
        ->set('flightTypeId', $fixture['flightType']->id)
        ->set('studentId', $fixture['student']->id)
        ->set('passengerCount', 1)
        ->set('routeId', $fixture['route']->id)
        ->set('aircraftId', $fixture['aircraft']->id)
        ->set('paymentMethod', 'transfer')
        ->set('discountAmount', '0.00')
        ->set('taxPercentage', '0.000')
        ->set('notes', 'Cotizacion QA demo.')
        ->call('saveSent')
        ->assertHasNoErrors();

    $quote = Quote::query()->firstOrFail();

    expect($quote->status)->toBe(QuoteStatus::Sent);
    expect($quote->total_amount)->toBe('180.00');

    Livewire::actingAs($manager)
        ->test(QuotesHub::class)
        ->call('convertQuote', $quote->id)
        ->assertHasNoErrors();

    $quote->refresh();
    $flight = $quote->flight()->firstOrFail();

    expect($quote->status)->toBe(QuoteStatus::Converted);
    expect($flight->status)->toBe(FlightStatus::PendingAssignment);
    expect($flight->student_id)->toBe($fixture['student']->id);
    expect($flight->aircraft_id)->toBe($fixture['aircraft']->id);

    Livewire::actingAs($operations)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->assertSee('Gestión de Vuelo')
        ->assertSee($fixture['aircraft']->registration)
        ->set('manageScheduledDepartureAt', $departure->format('Y-m-d\TH:i'))
        ->set('manageScheduledArrivalAt', $arrival->format('Y-m-d\TH:i'))
        ->set('managePilotId', $fixture['pilot']->id)
        ->set('manageInstructorId', $fixture['instructor']->id)
        ->set('managePassengerCount', 1)
        ->set('manageDispatchNotes', 'Gestion inicial QA demo.')
        ->call('manageFlight')
        ->assertHasNoErrors();

    $flight->refresh();

    expect($flight->status)->toBe(FlightStatus::Scheduled);
    expect($flight->pilot_id)->toBe($fixture['pilot']->id);
    expect($flight->instructor_id)->toBe($fixture['instructor']->id);

    $this->actingAs($manager)
        ->get(FlightBoard::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Vuelos');

    Livewire::actingAs($manager)
        ->test(FlightBoard::class)
        ->set('selectedDate', $departure->toDateString())
        ->assertSee($fixture['aircraft']->registration)
        ->assertSee($fixture['customer']->name);

    $checklist = app(GenerateFlightChecklist::class)->handle($flight, $fixture['checklistTemplate']);
    $items = $checklist->items()->orderBy('sort_order')->get();

    Livewire::actingAs($pilotUser)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->assertSee('Checklist QA demo')
        ->assertSee('Registrar Parámetros')
        ->call('startChecklist', $checklist->id)
        ->call('completeChecklistItem', $items[0]->id)
        ->call('completeChecklistItem', $items[1]->id)
        ->assertHasNoErrors();

    expect($checklist->refresh()->status)->toBe(ChecklistStatus::Completed);

    app(ChangeFlightStatus::class)->handle($operations, $flight->refresh(), FlightStatus::PreFlight, 'QA pre vuelo.');
    app(ChangeFlightStatus::class)->handle($operations, $flight->refresh(), FlightStatus::Authorized, 'QA autorizado.');

    Livewire::actingAs($pilotUser)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->assertSee('Registrar salida e iniciales')
        ->set('actualDepartureAt', $departure->format('Y-m-d\TH:i'))
        ->set('hobbsStart', '120.10')
        ->set('flightStart', '80.00')
        ->set('fuelBefore', '60.50')
        ->call('recordParameters')
        ->assertHasNoErrors();

    app(ChangeFlightStatus::class)->handle($pilotUser, $flight->refresh(), FlightStatus::InFlight, 'QA en vuelo.');

    Livewire::actingAs($pilotUser)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->assertSee('Registrar aterrizaje y finales')
        ->set('actualArrivalAt', $arrival->format('Y-m-d\TH:i'))
        ->set('hobbsEnd', '121.20')
        ->set('flightEnd', '81.10')
        ->set('fuelAfter', '42.25')
        ->set('parameterNotes', 'Parametros reales QA demo.')
        ->call('recordParameters')
        ->assertHasNoErrors()
        ->assertSee('Calculados')
        ->assertSee('66')
        ->assertSee('18.25');

    app(ChangeFlightStatus::class)->handle($pilotUser, $flight->refresh(), FlightStatus::Landed, 'QA aterrizado.');
    app(ChangeFlightStatus::class)->handle($operations, $flight->refresh(), FlightStatus::PostFlight, 'QA post vuelo.');

    Livewire::actingAs($pilotUser)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->call('closeOperationally')
        ->assertSee(FlightStatus::OperationallyClosed->label());

    Livewire::actingAs($operations)
        ->test(FlightDetail::class, ['record' => $flight->id])
        ->call('closeAdministratively')
        ->assertSee(FlightStatus::Closed->label());

    $flight->refresh()->load(['parameters']);
    $fixture['aircraft']->refresh();
    $fixture['enrollment']->refresh();

    expect($flight->status)->toBe(FlightStatus::Closed);
    expect($flight->parameters->hobbs_minutes)->toBe(66);
    expect($flight->parameters->flight_minutes)->toBe(66);
    expect($flight->parameters->fuel_consumed)->toBe('18.25');
    expect($fixture['aircraft']->current_hobbs_hours)->toBe('121.20');
    expect($fixture['aircraft']->current_flight_hours)->toBe('81.10');
    expect($fixture['enrollment']->credited_flight_hours)->toBe('1.10');

    expect(StudentFlightCredit::where('flight_id', $flight->id)->count())->toBe(1);
    expect(FuelMovement::where('flight_id', $flight->id)
        ->where('type', FuelMovementType::Issue->value)
        ->where('source', config('skyvip.fuel.flight_consumption_source'))
        ->where('quantity', '18.25')
        ->count())->toBe(1);
    expect(MaintenanceEvent::where('flight_id', $flight->id)
        ->where('status', MaintenanceEventStatus::Open->value)
        ->count())->toBe(1);
    expect(Alert::where('flight_id', $flight->id)
        ->where('source', AlertSource::FuelConsumption->value.':'.$flight->id)
        ->where('status', AlertStatus::Open->value)
        ->count())->toBe(1);
    expect(Alert::where('flight_id', $flight->id)
        ->where('severity', AlertSeverity::Critical->value)
        ->where('status', AlertStatus::Open->value)
        ->count())->toBe(1);
    expect(FlightFinancialEntry::where('flight_id', $flight->id)
        ->where('category', FinancialCategory::DirectCost->value)
        ->count())->toBe(2);
    expect(FlightFinancialEntry::where('flight_id', $flight->id)
        ->where('category', FinancialCategory::Revenue->value)
        ->where('amount', '180.00')
        ->count())->toBe(1);
    expect(FlightFinancialEntry::where('flight_id', $flight->id)
        ->where('category', FinancialCategory::DirectMargin->value)
        ->exists())->toBeTrue();

    Livewire::actingAs($manager)
        ->test(ManagementDashboard::class)
        ->assertSee('Ingresos generados hoy')
        ->assertSee('Costos directos hoy')
        ->assertSee('Margen directo hoy')
        ->assertSee('USD 180.00');
});

/**
 * @return array{
 *     manager: User,
 *     operations: User,
 *     pilotUser: User,
 *     customer: Customer,
 *     student: Student,
 *     enrollment: StudentEnrollment,
 *     aircraft: Aircraft,
 *     route: FlightRoute,
 *     flightType: FlightType,
 *     pilot: Pilot,
 *     instructor: Pilot,
 *     checklistTemplate: ChecklistTemplate
 * }
 */
function mainDemoFlowFixture(): array
{
    $manager = User::factory()->create(['email' => 'qa.manager@skyvip.test']);
    $manager->assignRole(RoleName::Management->value);
    $operations = User::factory()->create(['email' => 'qa.operations@skyvip.test']);
    $operations->assignRole(RoleName::Operations->value);
    $pilotUser = User::factory()->create(['email' => 'qa.pilot@skyvip.test']);
    $pilotUser->assignRole(RoleName::Pilot->value);

    $customer = Customer::factory()->create([
        'name' => 'Cliente QA Demo',
        'email' => 'cliente.qa.demo@skyvip.test',
    ]);
    $student = Student::factory()->create([
        'customer_id' => $customer->id,
        'name' => 'Estudiante QA Demo',
        'email' => 'estudiante.qa.demo@skyvip.test',
    ]);
    $program = StudentProgram::query()->create([
        'name' => 'Programa QA demo provisional',
        'description' => 'Programa ficticio para QA de demo.',
        'target_flight_hours' => null,
        'is_active' => true,
    ]);
    $enrollment = StudentEnrollment::query()->create([
        'student_id' => $student->id,
        'student_program_id' => $program->id,
        'started_on' => now()->toDateString(),
        'status' => 'active',
        'credited_flight_hours' => '0.00',
        'notes' => 'Inscripcion ficticia para QA demo.',
    ]);

    $aircraft = Aircraft::factory()->create([
        'registration' => 'HC-QA1',
        'display_name' => 'HC-QA1',
        'current_hobbs_hours' => '120.00',
        'current_flight_hours' => '80.00',
    ]);
    $route = FlightRoute::factory()->create(['name' => 'Ruta QA demo']);
    $flightType = FlightType::factory()->create([
        'code' => 'QA-TRAIN',
        'name' => 'Entrenamiento QA demo',
        'is_training' => true,
    ]);
    $pilot = Pilot::factory()->create(['name' => 'Piloto QA Demo', 'user_id' => $pilotUser->id]);
    $instructor = Pilot::factory()->create(['name' => 'Instructor QA Demo']);

    $tariff = TariffVersion::query()->create([
        'name' => 'Tarifario QA demo provisional',
        'starts_on' => now()->subDay()->toDateString(),
        'currency' => 'USD',
        'is_active' => true,
        'notes' => 'Tarifario ficticio para QA demo.',
    ]);
    AircraftHourlyRate::query()->create([
        'tariff_version_id' => $tariff->id,
        'aircraft_id' => $aircraft->id,
        'hourly_rate' => '180.00',
        'minimum_hours' => '0.00',
        'currency' => 'USD',
    ]);
    AircraftRouteEstimate::query()->create([
        'tariff_version_id' => $tariff->id,
        'aircraft_id' => $aircraft->id,
        'route_id' => $route->id,
        'estimated_flight_minutes' => 60,
        'estimated_hobbs_minutes' => 66,
    ]);

    FuelLocation::query()->create([
        'name' => 'Tanque QA demo',
        'airport_id' => $route->origin_airport_id,
        'is_active' => true,
        'notes' => 'Ubicacion ficticia para QA demo.',
    ]);
    MaintenanceRule::query()->create([
        'aircraft_id' => $aircraft->id,
        'aircraft_model_id' => null,
        'name' => 'Regla QA demo con intervalo configurado',
        'counter_basis' => MaintenanceCounterBasis::Flight,
        'interval_hours' => '0.50',
        'interval_days' => null,
        'blocks_aircraft' => true,
        'is_active' => true,
        'notes' => 'Regla ficticia con intervalo solo para QA demo.',
    ]);

    $checklistTemplate = app(CreateChecklistTemplate::class)->handle(new ChecklistTemplateData(
        name: 'Checklist QA demo',
        phase: 'preflight',
        version: 1,
        items: [
            new ChecklistTemplateItemData(
                label: 'Item QA general',
                section: 'General',
                description: 'Item ficticio sin parametro tecnico real.',
            ),
            new ChecklistTemplateItemData(
                label: 'Item QA final',
                section: 'General',
                description: 'Confirmacion ficticia para flujo demo.',
            ),
        ],
        aircraftModelId: $aircraft->aircraft_model_id,
        notes: 'Plantilla ficticia para QA demo.',
    ));

    return [
        'manager' => $manager,
        'operations' => $operations,
        'pilotUser' => $pilotUser,
        'customer' => $customer,
        'student' => $student,
        'enrollment' => $enrollment,
        'aircraft' => $aircraft,
        'route' => $route,
        'flightType' => $flightType,
        'pilot' => $pilot,
        'instructor' => $instructor,
        'checklistTemplate' => $checklistTemplate,
    ];
}
