<?php

namespace Database\Seeders;

use App\Enums\Access\RoleName;
use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertSource;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Checklists\ChecklistDataType;
use App\Enums\Customers\CustomerType;
use App\Enums\Finance\FinancialCategory;
use App\Enums\Finance\FinancialEntrySource;
use App\Enums\Flights\FlightStatus;
use App\Enums\Fuel\FuelMovementType;
use App\Enums\Quotes\QuoteStatus;
use App\Models\Aircraft;
use App\Models\AircraftHourlyRate;
use App\Models\AircraftModel;
use App\Models\AircraftRouteEstimate;
use App\Models\Airport;
use App\Models\Alert;
use App\Models\BillingProfile;
use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateItem;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\FlightChecklist;
use App\Models\FlightChecklistItem;
use App\Models\FlightFinancialEntry;
use App\Models\FlightType;
use App\Models\FuelLocation;
use App\Models\FuelMovement;
use App\Models\MaintenanceRule;
use App\Models\Pilot;
use App\Models\Quote;
use App\Models\Route;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentProgram;
use App\Models\TariffSurcharge;
use App\Models\TariffVersion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $pilotUser = User::query()
            ->where('email', 'piloto.demo@skyvip.test')
            ->firstOrFail();
        $instructorUser = User::query()
            ->where('email', 'instructor.demo@skyvip.test')
            ->firstOrFail();

        $model = AircraftModel::query()->updateOrCreate(
            ['manufacturer' => 'SKY VIP Demo', 'name' => 'Entrenador demo', 'variant' => 'MVP'],
            ['icao_type_code' => 'DEMO', 'notes' => 'Modelo ficticio para demo interna.'],
        );

        $hcCai = $this->aircraft($model, 'HC-CAI');
        $hcCov = $this->aircraft($model, 'HC-COV');

        $pilot = Pilot::query()->updateOrCreate(
            ['license_number' => 'DEMO-PILOT-001'],
            [
                'email' => 'piloto.demo@skyvip.test',
                'user_id' => $pilotUser->id,
                'name' => 'Piloto Demo',
                'is_active' => true,
            ],
        );

        $instructor = Pilot::query()->updateOrCreate(
            ['license_number' => 'DEMO-INST-001'],
            [
                'email' => 'instructor.demo@skyvip.test',
                'user_id' => $instructorUser->id,
                'name' => 'Ana Torres Demo',
                'is_active' => true,
            ],
        );

        $customer = Customer::query()->updateOrCreate(
            ['email' => 'cliente.demo@skyvip.test'],
            [
                'customer_type' => CustomerType::Person,
                'identification_type' => 'demo_id',
                'identification_number' => 'DEMO-CUSTOMER-001',
                'first_name' => 'Cliente',
                'last_name' => 'Demo SKY VIP',
                'name' => 'Cliente Demo SKY VIP',
                'phone' => '0990000000',
                'address' => 'Direccion ficticia cliente demo',
                'document_reference' => 'DEMO-CUSTOMER-001',
                'is_active' => true,
            ],
        );

        $companyCustomer = Customer::query()->updateOrCreate(
            ['email' => 'empresa.demo@skyvip.test'],
            [
                'customer_type' => CustomerType::Company,
                'identification_type' => 'demo_ruc',
                'identification_number' => 'DEMO-COMPANY-001',
                'legal_name' => 'Empresa Demo SKY VIP S.A.',
                'trade_name' => 'Empresa Demo SKY VIP',
                'name' => 'Empresa Demo SKY VIP',
                'phone' => '0990000002',
                'address' => 'Direccion ficticia empresa demo',
                'document_reference' => 'DEMO-COMPANY-001',
                'is_active' => true,
            ],
        );

        $payerCompany = Customer::query()->updateOrCreate(
            ['email' => 'pagadora.demo@skyvip.test'],
            [
                'customer_type' => CustomerType::Company,
                'identification_type' => 'demo_ruc',
                'identification_number' => 'DEMO-PAYER-001',
                'legal_name' => 'Empresa Pagadora Demo S.A.',
                'trade_name' => 'Pagadora Demo',
                'name' => 'Pagadora Demo',
                'phone' => '0990000003',
                'address' => 'Direccion ficticia pagadora demo',
                'document_reference' => 'DEMO-PAYER-001',
                'is_active' => true,
            ],
        );

        $defaultBilling = $this->billingProfile($customer, 'Cliente Demo SKY VIP', 'DEMO-CUSTOMER-001', true);
        $this->billingProfile($companyCustomer, 'Empresa Demo SKY VIP S.A.', 'DEMO-COMPANY-001', true);
        $this->billingProfile($customer, 'Empresa Pagadora Demo S.A.', 'DEMO-PAYER-001', false, $payerCompany);

        $student = Student::query()->updateOrCreate(
            ['customer_id' => $customer->id],
            [
                'customer_id' => $customer->id,
                'name' => $customer->displayName(),
                'email' => $customer->email,
                'phone' => $customer->phone,
                'is_active' => true,
                'notes' => 'Perfil academico ficticio vinculado al cliente persona.',
            ],
        );

        $program = StudentProgram::query()->updateOrCreate(
            ['name' => 'Programa demo provisional'],
            [
                'description' => 'Programa ficticio para demo. No representa una malla real.',
                'target_flight_hours' => null,
                'is_active' => true,
            ],
        );

        StudentEnrollment::query()->updateOrCreate(
            ['student_id' => $student->id, 'student_program_id' => $program->id],
            [
                'started_on' => '2026-07-01',
                'status' => 'active',
                'credited_flight_hours' => '0.00',
                'notes' => 'Inscripcion ficticia para demo.',
            ],
        );

        $origin = $this->airport('SVP1', 'SKY VIP Demo Norte');
        $destination = $this->airport('SVP2', 'SKY VIP Demo Costa');
        $alternate = $this->airport('SVP3', 'SKY VIP Demo Sierra');

        $routeOne = Route::query()->updateOrCreate(
            ['origin_airport_id' => $origin->id, 'destination_airport_id' => $destination->id],
            ['name' => 'Ruta demo norte-costa', 'is_active' => true],
        );

        $routeTwo = Route::query()->updateOrCreate(
            ['origin_airport_id' => $origin->id, 'destination_airport_id' => $alternate->id],
            ['name' => 'Ruta demo norte-sierra', 'is_active' => true],
        );

        $charterType = FlightType::query()->updateOrCreate(
            ['code' => 'CHARTER-DEMO'],
            ['name' => 'Charter demo', 'is_training' => false, 'is_active' => true],
        );

        $trainingType = FlightType::query()->updateOrCreate(
            ['code' => 'TRAIN-DEMO'],
            ['name' => 'Entrenamiento demo', 'is_training' => true, 'is_active' => true],
        );

        $tariff = TariffVersion::query()->updateOrCreate(
            ['name' => 'Tarifario demo provisional 2026'],
            [
                'starts_on' => '2026-07-01',
                'currency' => 'USD',
                'is_active' => true,
                'notes' => 'Tarifario ficticio. No representa reglas finales de precio, IVA ni recargos.',
            ],
        );

        $this->rate($tariff, $hcCai, '220.00');
        $this->rate($tariff, $hcCov, '240.00');
        $this->routeEstimate($tariff, $hcCai, $routeOne, 55, 65);
        $this->routeEstimate($tariff, $hcCov, $routeTwo, 70, 82);

        TariffSurcharge::query()->updateOrCreate(
            ['tariff_version_id' => $tariff->id, 'code' => 'DEMO-SURCHARGE'],
            [
                'name' => 'Recargo demo provisional',
                'amount' => '25.00',
                'is_active' => true,
                'notes' => 'Recargo ficticio para demo.',
            ],
        );

        $quote = Quote::query()->updateOrCreate(
            ['customer_id' => $customer->id, 'aircraft_id' => $hcCai->id, 'route_id' => $routeOne->id],
            [
                'tariff_version_id' => $tariff->id,
                'flight_type_id' => $charterType->id,
                'status' => QuoteStatus::Converted->value,
                'quoted_flight_minutes' => 55,
                'quoted_hobbs_minutes' => 65,
                'base_amount' => '220.00',
                'discount_amount' => '0.00',
                'tax_amount' => '0.00',
                'surcharge_amount' => '25.00',
                'total_amount' => '245.00',
                'pricing_snapshot' => [
                    'demo' => true,
                    'rule' => 'Provisional demo snapshot; formulas pending.',
                ],
                'billing_profile_id' => $defaultBilling->id,
                'billing_snapshot' => $defaultBilling->snapshot(),
                'approved_at' => now(),
                'converted_at' => now(),
                'notes' => 'Cotizacion ficticia convertida para demo.',
            ],
        );

        $quote->passengers()->updateOrCreate(
            ['document_type' => 'national_id', 'document_number' => 'DEMO-PAX-001'],
            ['names' => 'Pasajero Demo Uno'],
        );
        $quote->passengers()->updateOrCreate(
            ['document_type' => 'passport', 'document_number' => 'DEMO-PAX-002'],
            ['names' => 'Pasajero Demo Dos'],
        );
        $quote->update(['passenger_count' => $quote->passengers()->count()]);

        $flightOne = $this->flight(
            quote: $quote,
            customer: $customer,
            student: null,
            aircraft: $hcCai,
            route: $routeOne,
            flightType: $charterType,
            pilot: $pilot,
            instructor: null,
            departure: CarbonImmutable::parse('2026-07-15 14:00:00', 'America/Guayaquil'),
            arrival: CarbonImmutable::parse('2026-07-15 15:20:00', 'America/Guayaquil'),
        );

        $quote->passengers()->get()->each(function ($passenger) use ($flightOne): void {
            $flightOne->passengers()->updateOrCreate(
                ['document_type' => $passenger->document_type->value, 'document_number' => $passenger->document_number],
                ['quote_passenger_id' => $passenger->id, 'names' => $passenger->names],
            );
        });

        $flightTwo = $this->flight(
            quote: null,
            customer: $customer,
            student: $student,
            aircraft: $hcCov,
            route: $routeTwo,
            flightType: $trainingType,
            pilot: $pilot,
            instructor: $instructor,
            departure: CarbonImmutable::parse('2026-07-16 09:00:00', 'America/Guayaquil'),
            arrival: CarbonImmutable::parse('2026-07-16 10:30:00', 'America/Guayaquil'),
        );

        $template = ChecklistTemplate::query()->updateOrCreate(
            ['name' => 'Checklist demo resumido', 'phase' => 'preflight', 'version' => 1],
            [
                'aircraft_model_id' => $model->id,
                'flight_type_id' => $charterType->id,
                'responsible_role' => RoleName::Operations->value,
                'is_active' => true,
                'notes' => 'Plantilla ficticia resumida para demo. No contiene parametros tecnicos reales.',
            ],
        );

        $item = ChecklistTemplateItem::query()->updateOrCreate(
            ['checklist_template_id' => $template->id, 'label' => 'Item demo general'],
            [
                'section' => 'General',
                'description' => 'Item ficticio sin parametros tecnicos reales.',
                'responsible_role' => RoleName::Operations->value,
                'data_type' => ChecklistDataType::Confirmation->value,
                'is_required' => true,
                'is_critical' => false,
                'sort_order' => 1,
            ],
        );

        $flightChecklist = FlightChecklist::query()->updateOrCreate(
            ['flight_id' => $flightOne->id, 'checklist_template_id' => $template->id],
            [
                'name_snapshot' => $template->name,
                'phase_snapshot' => $template->phase,
                'responsible_role_snapshot' => $template->responsible_role,
                'version_snapshot' => $template->version,
            ],
        );

        FlightChecklistItem::query()->updateOrCreate(
            ['flight_checklist_id' => $flightChecklist->id, 'checklist_template_item_id' => $item->id],
            [
                'section_snapshot' => $item->section,
                'label_snapshot' => $item->label,
                'description_snapshot' => $item->description,
                'responsible_role_snapshot' => $item->responsible_role,
                'data_type_snapshot' => $item->data_type,
                'is_required_snapshot' => $item->is_required,
                'is_critical_snapshot' => $item->is_critical,
                'sort_order' => $item->sort_order,
            ],
        );

        $fuelLocation = FuelLocation::query()->updateOrCreate(
            ['name' => 'Tanque demo SKY VIP'],
            ['airport_id' => $origin->id, 'is_active' => true, 'notes' => 'Ubicacion ficticia de combustible.'],
        );

        $this->fuelMovement($fuelLocation, null, null, FuelMovementType::Receipt, '120.00', 'demo_receipt:initial', 'Recepcion ficticia inicial para demo.');
        $this->fuelMovement($fuelLocation, $hcCai, $flightOne, FuelMovementType::Issue, '18.25', 'flight_consumption', 'Consumo ficticio asociado a vuelo demo.');
        $this->financialEntry($flightOne, FinancialCategory::Revenue, FinancialEntrySource::RevenueSnapshot, 'Ingreso demo desde cotizacion', '245.00');
        $this->financialEntry($flightOne, FinancialCategory::DirectCost, FinancialEntrySource::FuelConsumption, 'Costo directo demo combustible', '109.50');
        $this->financialEntry($flightOne, FinancialCategory::DirectCost, FinancialEntrySource::MaintenanceReserve, 'Reserva directa demo mantenimiento', '43.33');
        $this->financialEntry($flightOne, FinancialCategory::DirectMargin, FinancialEntrySource::DirectMargin, 'Margen directo demo provisional', '92.17');

        foreach ([$hcCai, $hcCov] as $aircraft) {
            MaintenanceRule::query()->updateOrCreate(
                ['aircraft_id' => $aircraft->id, 'name' => 'Regla demo documental'],
                [
                    'counter_basis' => null,
                    'interval_hours' => null,
                    'interval_days' => null,
                    'blocks_aircraft' => false,
                    'is_active' => true,
                    'notes' => 'Regla ficticia sin frecuencia real confirmada.',
                ],
            );
        }

        Alert::query()->updateOrCreate(
            ['source' => 'demo:operational:open'],
            [
                'type' => AlertSource::CriticalChecklistPending->value,
                'fingerprint' => 'demo:operational:open',
                'severity' => AlertSeverity::High->value,
                'title' => 'Alerta demo operacional',
                'message' => 'Alerta ficticia para dashboard demo.',
                'status' => AlertStatus::Open->value,
                'detected_at' => now(),
                'flight_id' => $flightOne->id,
                'aircraft_id' => $hcCai->id,
            ],
        );

        Alert::query()->updateOrCreate(
            ['source' => 'demo:maintenance:acknowledged'],
            [
                'type' => AlertSource::MaintenanceEvent->value,
                'fingerprint' => 'demo:maintenance:acknowledged',
                'severity' => AlertSeverity::Medium->value,
                'title' => 'Alerta demo mantenimiento',
                'message' => 'Recordatorio ficticio sin frecuencia real.',
                'status' => AlertStatus::Acknowledged->value,
                'detected_at' => now(),
                'acknowledged_at' => now(),
                'acknowledged_by_user_id' => $pilotUser->id,
                'aircraft_id' => $hcCov->id,
            ],
        );

        Alert::query()->updateOrCreate(
            ['source' => 'demo:administrative:resolved'],
            [
                'type' => AlertSource::AdministrativeClosurePending->value,
                'fingerprint' => 'demo:administrative:resolved',
                'severity' => AlertSeverity::Info->value,
                'title' => 'Alerta demo resuelta',
                'message' => 'Alerta ficticia cerrada para demostrar el ciclo completo.',
                'status' => AlertStatus::Resolved->value,
                'detected_at' => now()->subDay(),
                'resolved_at' => now(),
                'resolved_by_user_id' => $instructorUser->id,
                'resolution_notes' => 'Cierre demo sin efecto operacional real.',
                'flight_id' => $flightOne->id,
            ],
        );

        $flightTwo->update(['dispatch_notes' => 'Vuelo de entrenamiento ficticio para demo.']);
    }

    private function billingProfile(Customer $owner, string $name, string $identification, bool $default, ?Customer $source = null): BillingProfile
    {
        $source ??= $owner;

        if ($default) {
            BillingProfile::query()
                ->where('customer_id', $owner->id)
                ->update(['is_default' => false]);
        }

        return BillingProfile::query()->updateOrCreate(
            ['customer_id' => $owner->id, 'identification_number' => $identification],
            [
                'profile_type' => $source->customer_type,
                'identification_type' => $source->identification_type,
                'billing_name' => $name,
                'email' => $source->email,
                'phone' => $source->phone,
                'address' => $source->address,
                'is_active' => true,
                'is_default' => $default,
                'notes' => 'Perfil de facturacion ficticio para demo.',
            ],
        );
    }

    private function aircraft(AircraftModel $model, string $registration): Aircraft
    {
        return Aircraft::query()->updateOrCreate(
            ['registration' => $registration],
            [
                'aircraft_model_id' => $model->id,
                'display_name' => $registration,
                'current_hobbs_hours' => '0.00',
                'current_flight_hours' => '0.00',
                'is_active' => true,
            ],
        );
    }

    private function airport(string $code, string $name): Airport
    {
        return Airport::query()->updateOrCreate(
            ['code' => $code],
            ['name' => $name, 'city' => 'Demo', 'country' => 'Ecuador', 'is_active' => true],
        );
    }

    private function rate(TariffVersion $tariff, Aircraft $aircraft, string $amount): void
    {
        AircraftHourlyRate::query()->updateOrCreate(
            ['tariff_version_id' => $tariff->id, 'aircraft_id' => $aircraft->id],
            ['hourly_rate' => $amount, 'minimum_hours' => '0.00', 'currency' => 'USD'],
        );
    }

    private function routeEstimate(TariffVersion $tariff, Aircraft $aircraft, Route $route, int $flightMinutes, int $hobbsMinutes): void
    {
        AircraftRouteEstimate::query()->updateOrCreate(
            ['tariff_version_id' => $tariff->id, 'aircraft_id' => $aircraft->id, 'route_id' => $route->id],
            ['estimated_flight_minutes' => $flightMinutes, 'estimated_hobbs_minutes' => $hobbsMinutes],
        );
    }

    private function flight(
        ?Quote $quote,
        Customer $customer,
        ?Student $student,
        Aircraft $aircraft,
        Route $route,
        FlightType $flightType,
        Pilot $pilot,
        ?Pilot $instructor,
        CarbonImmutable $departure,
        CarbonImmutable $arrival,
    ): Flight {
        return Flight::query()->updateOrCreate(
            [
                'aircraft_id' => $aircraft->id,
                'scheduled_departure_at' => $departure->utc(),
            ],
            [
                'quote_id' => $quote?->id,
                'customer_id' => $customer->id,
                'student_id' => $student?->id,
                'route_id' => $route->id,
                'flight_type_id' => $flightType->id,
                'pilot_id' => $pilot->id,
                'instructor_id' => $instructor?->id,
                'status' => FlightStatus::Scheduled->value,
                'scheduled_arrival_at' => $arrival->utc(),
                'passenger_count' => $student === null ? 2 : 1,
                'dispatch_notes' => 'Vuelo ficticio para demo interna.',
            ],
        );
    }

    private function fuelMovement(
        FuelLocation $location,
        ?Aircraft $aircraft,
        ?Flight $flight,
        FuelMovementType $type,
        string $quantity,
        string $source,
        string $notes,
    ): void {
        $identity = $flight instanceof Flight
            ? ['flight_id' => $flight->id, 'source' => $source]
            : ['source' => $source];

        FuelMovement::query()->updateOrCreate(
            $identity,
            [
                'fuel_location_id' => $location->id,
                'aircraft_id' => $aircraft?->id,
                'flight_id' => $flight?->id,
                'type' => $type,
                'quantity' => $quantity,
                'unit_cost' => '6.0000',
                'currency' => 'USD',
                'occurred_at' => now(),
                'notes' => $notes,
            ],
        );
    }

    private function financialEntry(
        Flight $flight,
        FinancialCategory $category,
        FinancialEntrySource $source,
        string $description,
        string $amount,
    ): void {
        FlightFinancialEntry::query()->updateOrCreate(
            [
                'flight_id' => $flight->id,
                'category' => $category->value,
                'source' => $source->value,
            ],
            [
                'description' => $description,
                'amount' => $amount,
                'currency' => 'USD',
                'snapshot' => [
                    'provisional' => true,
                    'demo_seeded' => true,
                    'note' => 'Dato financiero ficticio para demo; no representa rentabilidad final.',
                ],
            ],
        );
    }
}
