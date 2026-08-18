<?php

namespace Database\Seeders;

use App\Enums\Flights\FlightStatus;
use App\Enums\Fuel\FuelMovementType;
use App\Enums\Passengers\PassengerDocumentType;
use App\Enums\Quotes\QuoteStatus;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\FlightType;
use App\Models\FuelLocation;
use App\Models\FuelMovement;
use App\Models\Pilot;
use App\Models\Quote;
use App\Models\Route;
use App\Services\Finance\FuelCostCalculator;
use App\ValueObjects\DecimalQuantity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class HistoricalFlights2026Seeder extends Seeder
{
    private const SOURCE = 'HISTORICAL-FLIGHTS-2026';

    /** @var list<string> */
    private const DEPARTURE_TIMES = ['07:30', '08:30', '09:30', '10:30', '13:30', '14:30'];

    /**
     * Seeds the supplied 2026 historical matrix without changing aircraft master counters.
     */
    public function run(): void
    {
        $records = $this->records();
        $aircraft = Aircraft::query()->orderBy('id')->get();
        $pilots = Pilot::query()->orderBy('id')->get();
        $customers = Customer::query()->orderBy('id')->get();
        $flightTypes = FlightType::query()->orderBy('id')->get();
        $fuelLocation = FuelLocation::query()->where('is_active', true)->orderBy('id')->first();

        $this->assertRequiredRelation($aircraft, 'aeronaves');
        $this->assertRequiredRelation($pilots, 'pilotos/instructores');
        $this->assertRequiredRelation($customers, 'clientes');
        $this->assertRequiredRelation($flightTypes, 'tipos de vuelo');

        if (! $fuelLocation instanceof FuelLocation) {
            throw new LogicException('No se puede ejecutar HistoricalFlights2026Seeder: no existe una ubicación de combustible activa.');
        }

        $typesByReference = $this->resolveFlightTypes($records, $flightTypes);
        $routesByReference = $this->resolveRoutes($records);
        $counterCursors = $this->initialCounterCursors($records, $aircraft);
        $resolvedTypes = [];

        DB::transaction(function () use ($records, $aircraft, $pilots, $customers, $typesByReference, $routesByReference, $fuelLocation, &$counterCursors, &$resolvedTypes): void {
            foreach ($records as $index => $record) {
                $rowNumber = $index + 1;
                /** @var Aircraft $selectedAircraft */
                $selectedAircraft = $aircraft[$index % $aircraft->count()];
                /** @var Pilot $selectedPilot */
                $selectedPilot = $pilots[$index % $pilots->count()];
                /** @var Customer $selectedCustomer */
                $selectedCustomer = $customers[$index % $customers->count()];
                /** @var FlightType $flightType */
                $flightType = $typesByReference[$record['tipo_ref']];
                /** @var Route|null $route */
                $route = $routesByReference[$record['ruta']] ?? null;

                $instructor = $flightType->is_training
                    ? $pilots[($index + 1) % $pilots->count()]
                    : null;

                if ($instructor?->is($selectedPilot)) {
                    $instructor = null;
                }

                $departure = CarbonImmutable::createFromFormat(
                    'Y-m-d H:i',
                    $record['fecha'].' '.self::DEPARTURE_TIMES[$index % count(self::DEPARTURE_TIMES)],
                    'America/Guayaquil',
                );
                $arrival = $departure->addMinutes($this->durationMinutes($record['hobbs']));
                $sourceKey = self::SOURCE.':'.str_pad((string) $rowNumber, 3, '0', STR_PAD_LEFT);
                $quote = $this->quoteFor(
                    $sourceKey,
                    $record,
                    $selectedCustomer,
                    $selectedAircraft,
                    $route,
                    $flightType,
                    $departure,
                );

                $passenger = $quote->passengers()->updateOrCreate(
                    [
                        'document_type' => PassengerDocumentType::Passport->value,
                        'document_number' => 'HIST-2026-'.str_pad((string) $rowNumber, 3, '0', STR_PAD_LEFT),
                    ],
                    ['names' => 'Pasajero histórico '.str_pad((string) $rowNumber, 3, '0', STR_PAD_LEFT)],
                );
                $quote->update(['passenger_count' => $quote->passengers()->count()]);

                $flight = Flight::query()->updateOrCreate(
                    ['quote_id' => $quote->id],
                    [
                        'customer_id' => $selectedCustomer->id,
                        'aircraft_id' => $selectedAircraft->id,
                        'route_id' => $route?->id,
                        'flight_type_id' => $flightType->id,
                        'pilot_id' => $selectedPilot->id,
                        'instructor_id' => $instructor?->id,
                        'status' => FlightStatus::Closed->value,
                        'scheduled_departure_at' => $departure->utc(),
                        'scheduled_arrival_at' => $arrival->utc(),
                        'actual_departure_at' => $departure->utc(),
                        'actual_arrival_at' => $arrival->utc(),
                        'passenger_count' => 1,
                        'dispatch_notes' => "{$sourceKey}. Histórico importado desde la matriz proporcionada.",
                        'operational_notes' => 'Sin refill. Los contadores corresponden a la secuencia histórica de esta aeronave.',
                        'operationally_closed_at' => $arrival->utc(),
                        'administratively_closed_at' => $arrival->utc(),
                    ],
                );

                $flight->passengers()->updateOrCreate(
                    [
                        'document_type' => $passenger->document_type->value,
                        'document_number' => $passenger->document_number,
                    ],
                    [
                        'quote_passenger_id' => $passenger->id,
                        'names' => $passenger->names,
                    ],
                );

                $this->seedParameters($flight, $record, $counterCursors[$selectedAircraft->id]);
                $this->seedFuelConsumption($flight, $selectedAircraft, $fuelLocation, $record, $arrival);

                $flight->statusHistory()->firstOrCreate(
                    ['to_status' => FlightStatus::Closed->value],
                    [
                        'from_status' => null,
                        'changed_by_user_id' => null,
                        'notes' => "{$sourceKey}. Vuelo histórico cargado directamente en estado cerrado.",
                    ],
                );

                $resolvedTypes[$record['tipo_ref']] = trim($flightType->code.' — '.$flightType->name);
            }
        });

        $this->command?->info('Se cargaron o actualizaron exactamente '.count($records).' vuelos históricos de 2026.');
        foreach ($resolvedTypes as $reference => $resolvedType) {
            $this->command?->line("{$reference}: {$resolvedType}");
        }

        $this->call(HistoricalFlights2026FinancialSeeder::class);
    }

    /**
     * @param  array{fecha: string, tipo_ref: string, ruta: string, hobbs: string, flight: string, fuel_salida: string, fuel_llegada: string, f_est: string}  $record
     */
    private function quoteFor(string $sourceKey, array $record, Customer $customer, Aircraft $aircraft, ?Route $route, FlightType $flightType, CarbonImmutable $departure): Quote
    {
        $realFlightMinutes = $this->durationMinutes($record['flight']);

        return Quote::query()->firstOrCreate(
            ['notes' => $sourceKey],
            [
                'customer_id' => $customer->id,
                'aircraft_id' => $aircraft->id,
                'route_id' => $route?->id,
                'flight_type_id' => $flightType->id,
                'status' => QuoteStatus::Converted->value,
                'quoted_flight_minutes' => $this->estimatedFlightMinutes($realFlightMinutes, $record['f_est']),
                'quoted_hobbs_minutes' => $this->durationMinutes($record['hobbs']),
                'base_amount' => '0.00',
                'discount_amount' => '0.00',
                'tax_amount' => '0.00',
                'surcharge_amount' => '0.00',
                'total_amount' => '0.00',
                'currency' => 'USD',
                'pricing_snapshot' => [
                    'historical_source' => [
                        'key' => $sourceKey,
                        'type_reference' => $record['tipo_ref'],
                        'route_reference' => $record['ruta'],
                        'estimated_cost_factor' => $record['f_est'],
                        'refill_gallons' => '0.00',
                    ],
                    'operational_costing' => [
                        'hourly_cost' => (string) ($aircraft->aircraft_hourly_cost ?? '0.0000'),
                        'source' => 'aircraft.aircraft_hourly_cost',
                    ],
                ],
                'approved_at' => $departure->utc(),
                'converted_at' => $departure->utc(),
                'created_at' => $departure->utc(),
                'updated_at' => $departure->utc(),
            ],
        );
    }

    /**
     * @param  array{fecha: string, tipo_ref: string, ruta: string, hobbs: string, flight: string, fuel_salida: string, fuel_llegada: string, f_est: string}  $record
     * @param  array{hobbs: int, flight: int}  $cursor
     */
    private function seedParameters(Flight $flight, array $record, array &$cursor): void
    {
        $hobbs = DecimalQuantity::fromString($record['hobbs'], 'Hobbs histórico');
        $flightQuantity = DecimalQuantity::fromString($record['flight'], 'Flight histórico');
        $fuelBefore = DecimalQuantity::fromString($record['fuel_salida'], 'Combustible de salida');
        $fuelAfter = DecimalQuantity::fromString($record['fuel_llegada'], 'Combustible de llegada');

        $hobbsStart = DecimalQuantity::fromMinorUnits($cursor['hobbs']);
        $flightStart = DecimalQuantity::fromMinorUnits($cursor['flight']);
        $cursor['hobbs'] += $hobbs->minorUnits;
        $cursor['flight'] += $flightQuantity->minorUnits;

        $flight->parameters()->updateOrCreate(
            ['flight_id' => $flight->id],
            [
                'hobbs_start' => $hobbsStart->value,
                'hobbs_end' => DecimalQuantity::fromMinorUnits($cursor['hobbs'])->value,
                'flight_start' => $flightStart->value,
                'flight_end' => DecimalQuantity::fromMinorUnits($cursor['flight'])->value,
                'hobbs_minutes' => $this->durationMinutes($record['hobbs']),
                'flight_minutes' => $this->durationMinutes($record['flight']),
                'fuel_before' => $fuelBefore->value,
                'fuel_after' => $fuelAfter->value,
                'fuel_consumed' => $fuelBefore->difference($fuelAfter, 'Combustible consumido')->value,
                'no_incidents_declared' => true,
                'notes' => 'Fuente histórica 2026. Refill: 0.00 galones.',
            ],
        );
    }

    /**
     * @param  array{fecha: string, tipo_ref: string, ruta: string, hobbs: string, flight: string, fuel_salida: string, fuel_llegada: string, f_est: string}  $record
     */
    private function seedFuelConsumption(Flight $flight, Aircraft $aircraft, FuelLocation $fuelLocation, array $record, CarbonImmutable $arrival): void
    {
        $consumed = DecimalQuantity::fromString($record['fuel_salida'], 'Combustible de salida')
            ->difference(DecimalQuantity::fromString($record['fuel_llegada'], 'Combustible de llegada'), 'Combustible consumido');
        $unitCost = app(FuelCostCalculator::class)->unitCost($aircraft);
        $totalCost = app(FuelCostCalculator::class)->total($consumed, $unitCost);

        FuelMovement::query()->updateOrCreate(
            [
                'flight_id' => $flight->id,
                'source' => config('skyvip.fuel.flight_consumption_source', 'flight_consumption'),
            ],
            [
                'fuel_location_id' => $fuelLocation->id,
                'aircraft_id' => $aircraft->id,
                'type' => FuelMovementType::Issue->value,
                'quantity' => $consumed->value,
                'unit_cost' => $unitCost->value,
                'total_cost' => $totalCost->value,
                'currency' => config('skyvip.finance.currency', 'USD'),
                'movement_date' => $arrival->toDateString(),
                'occurred_at' => $arrival->utc(),
                'notes' => 'Consumo histórico 2026 generado desde combustible de salida y llegada. Refill: 0.00 galones.',
            ],
        );
    }

    /**
     * @param  list<array{fecha: string, tipo_ref: string, ruta: string, hobbs: string, flight: string, fuel_salida: string, fuel_llegada: string, f_est: string}>  $records
     * @param  Collection<int, Aircraft>  $aircraft
     * @return array<int, array{hobbs: int, flight: int}>
     */
    private function initialCounterCursors(array $records, Collection $aircraft): array
    {
        $assignedTotals = $aircraft->mapWithKeys(fn (Aircraft $item): array => [$item->id => ['hobbs' => 0, 'flight' => 0]])->all();

        foreach ($records as $index => $record) {
            /** @var Aircraft $selectedAircraft */
            $selectedAircraft = $aircraft[$index % $aircraft->count()];
            $assignedTotals[$selectedAircraft->id]['hobbs'] += DecimalQuantity::fromString($record['hobbs'], 'Hobbs histórico')->minorUnits;
            $assignedTotals[$selectedAircraft->id]['flight'] += DecimalQuantity::fromString($record['flight'], 'Flight histórico')->minorUnits;
        }

        return $aircraft->mapWithKeys(function (Aircraft $item) use ($assignedTotals): array {
            $hobbsCurrent = DecimalQuantity::fromString((string) $item->current_hobbs_hours, 'Hobbs actual')->minorUnits;
            $flightCurrent = DecimalQuantity::fromString((string) $item->current_flight_hours, 'Flight actual')->minorUnits;
            $flightStart = max(0, $flightCurrent - $assignedTotals[$item->id]['flight']);
            $hobbsStart = max(0, $hobbsCurrent - $assignedTotals[$item->id]['hobbs'], $flightStart);

            return [$item->id => ['hobbs' => $hobbsStart, 'flight' => $flightStart]];
        })->all();
    }

    /**
     * @param  list<array{fecha: string, tipo_ref: string, ruta: string, hobbs: string, flight: string, fuel_salida: string, fuel_llegada: string, f_est: string}>  $records
     * @param  Collection<int, FlightType>  $flightTypes
     * @return array<string, FlightType>
     */
    private function resolveFlightTypes(array $records, Collection $flightTypes): array
    {
        $resolved = [];

        foreach (array_unique(array_column($records, 'tipo_ref')) as $reference) {
            $normalizedReference = $this->normalize((string) $reference);
            $exact = $flightTypes->first(fn (FlightType $type): bool => in_array($normalizedReference, [
                $this->normalize($type->code),
                $this->normalize($type->name),
            ], true));

            if ($exact instanceof FlightType) {
                $resolved[$reference] = $exact;

                continue;
            }

            $keywords = $this->typeKeywords((string) $reference);
            $matching = $flightTypes
                ->filter(function (FlightType $type) use ($keywords): bool {
                    $typeText = $this->normalize($type->code.' '.$type->name);

                    return collect($keywords)->contains(fn (string $keyword): bool => str_contains($typeText, $keyword));
                })
                ->sortBy(fn (FlightType $type): array => [
                    min(array_map(fn (string $keyword): int => levenshtein($this->normalize($type->code.' '.$type->name), $keyword), $keywords)),
                    $type->id,
                ])
                ->first();

            $resolved[$reference] = $matching instanceof FlightType
                ? $matching
                : $flightTypes->sortBy(fn (FlightType $type): array => [
                    levenshtein($this->normalize($type->code.' '.$type->name), $normalizedReference),
                    $type->id,
                ])->first();
        }

        return $resolved;
    }

    /**
     * @param  list<array{fecha: string, tipo_ref: string, ruta: string, hobbs: string, flight: string, fuel_salida: string, fuel_llegada: string, f_est: string}>  $records
     * @return array<string, Route>
     */
    private function resolveRoutes(array $records): array
    {
        $airportCodes = collect($records)
            ->flatMap(fn (array $record): array => [explode('-', $record['ruta'])[0], Str::afterLast($record['ruta'], '-')])
            ->unique()
            ->values();
        $airports = Airport::query()
            ->whereIn('code', $airportCodes)
            ->get()
            ->keyBy(fn (Airport $airport): string => strtoupper($airport->code));
        $routes = Route::query()
            ->whereIn('origin_airport_id', $airports->pluck('id'))
            ->whereIn('destination_airport_id', $airports->pluck('id'))
            ->get()
            ->keyBy(fn (Route $route): string => $route->origin_airport_id.':'.$route->destination_airport_id);
        $resolved = [];

        foreach (array_unique(array_column($records, 'ruta')) as $reference) {
            $origin = $airports->get(strtoupper(explode('-', $reference)[0]));
            $destination = $airports->get(strtoupper(Str::afterLast($reference, '-')));

            if ($origin instanceof Airport && $destination instanceof Airport) {
                $route = $routes->get($origin->id.':'.$destination->id);

                if ($route instanceof Route) {
                    $resolved[$reference] = $route;
                }
            }
        }

        return $resolved;
    }

    private function estimatedFlightMinutes(int $realFlightMinutes, string $factor): int
    {
        if (preg_match('/^(\d+)\.(\d{3})$/', $factor, $matches) !== 1) {
            throw new LogicException("El factor estimado [{$factor}] debe tener tres decimales.");
        }

        $thousandths = ((int) $matches[1] * 1000) + (int) $matches[2];

        return max(1, intdiv(($realFlightMinutes * $thousandths) + 500, 1000));
    }

    private function durationMinutes(string $hours): int
    {
        $quantity = DecimalQuantity::fromString($hours, 'Duración histórica');

        return intdiv(($quantity->minorUnits * 60) + 50, 100);
    }

    /** @return list<string> */
    private function typeKeywords(string $reference): array
    {
        return match ($this->normalize($reference)) {
            'PHORAS', 'PAQUETEHORAS', '1HORA', 'HORAS' => ['HORAS', 'HORA', 'PAQUETE', 'ENTRENAMIENTO'],
            'PPRIVADO' => ['PRIVADO', 'PRIVATE'],
            'CHARTER' => ['CHARTER'],
            'CHEQUEODGAC' => ['CHEQUEO', 'DGAC', 'CHECK'],
            'TRASLADO' => ['TRASLADO', 'FERRY', 'TRANSFER'],
            'PRUEBA' => ['PRUEBA', 'TEST'],
            default => [$this->normalize($reference)],
        };
    }

    private function normalize(string $value): string
    {
        return (string) Str::of(Str::ascii($value))->upper()->replaceMatches('/[^A-Z0-9]/', '');
    }

    private function assertRequiredRelation(Collection $items, string $relation): void
    {
        if ($items->isEmpty()) {
            throw new LogicException("No se puede ejecutar HistoricalFlights2026Seeder: no existen {$relation}.");
        }
    }

    /**
     * @return list<array{fecha: string, tipo_ref: string, ruta: string, hobbs: string, flight: string, fuel_salida: string, fuel_llegada: string, f_est: string}>
     */
    private function records(): array
    {
        return [
            ['fecha' => '2026-06-01', 'tipo_ref' => 'TRASLADO', 'ruta' => 'SECU-SEGU', 'hobbs' => '1.4', 'flight' => '1.2', 'fuel_salida' => '44', 'fuel_llegada' => '28', 'f_est' => '0.974'],
            ['fecha' => '2026-06-03', 'tipo_ref' => 'PRUEBA', 'ruta' => 'SEGU-SEGU', 'hobbs' => '0.6', 'flight' => '0.4', 'fuel_salida' => '28', 'fuel_llegada' => '24', 'f_est' => '1.386'],
            ['fecha' => '2026-06-04', 'tipo_ref' => 'HORAS', 'ruta' => 'SEGU-SEGU', 'hobbs' => '1.9', 'flight' => '1.7', 'fuel_salida' => '45', 'fuel_llegada' => '26', 'f_est' => '0.995'],
            ['fecha' => '2026-06-05', 'tipo_ref' => 'P- HORAS', 'ruta' => 'SEGU-SECC-SEGU', 'hobbs' => '3.3', 'flight' => '2.9', 'fuel_salida' => '55', 'fuel_llegada' => '21', 'f_est' => '0.996'],
            ['fecha' => '2026-06-09', 'tipo_ref' => 'P- HORAS', 'ruta' => 'SEGU-SEGU', 'hobbs' => '1.0', 'flight' => '0.8', 'fuel_salida' => '60', 'fuel_llegada' => '54', 'f_est' => '1.257'],
            ['fecha' => '2026-06-10', 'tipo_ref' => 'P PRIVADO', 'ruta' => 'SEGU-SEGU', 'hobbs' => '1.1', 'flight' => '0.8', 'fuel_salida' => '60', 'fuel_llegada' => '50', 'f_est' => '1.176'],
            ['fecha' => '2026-06-11', 'tipo_ref' => 'CHARTER', 'ruta' => 'SEGU-MNV-SAV-SEGU', 'hobbs' => '2.7', 'flight' => '2.3', 'fuel_salida' => '60', 'fuel_llegada' => '29', 'f_est' => '0.975'],
            ['fecha' => '2026-06-12', 'tipo_ref' => 'P PRIVADO', 'ruta' => 'SEGU-SEGU', 'hobbs' => '1.0', 'flight' => '0.8', 'fuel_salida' => '60', 'fuel_llegada' => '49', 'f_est' => '1.031'],
            ['fecha' => '2026-06-15', 'tipo_ref' => 'P PRIVADO', 'ruta' => 'SEGU-SEGU', 'hobbs' => '1.4', 'flight' => '1.1', 'fuel_salida' => '42', 'fuel_llegada' => '32', 'f_est' => '1.212'],
            ['fecha' => '2026-06-17', 'tipo_ref' => 'P PRIVADO', 'ruta' => 'SEGU-SEGU', 'hobbs' => '0.6', 'flight' => '0.3', 'fuel_salida' => '60', 'fuel_llegada' => '57', 'f_est' => '1.849'],
            ['fecha' => '2026-06-18', 'tipo_ref' => 'P PRIVADO', 'ruta' => 'SEGU-SEGU', 'hobbs' => '1.1', 'flight' => '0.8', 'fuel_salida' => '35', 'fuel_llegada' => '28', 'f_est' => '1.324'],
            ['fecha' => '2026-06-19', 'tipo_ref' => 'P PRIVADO', 'ruta' => 'SEGU-SEGU', 'hobbs' => '1.3', 'flight' => '1.1', 'fuel_salida' => '50', 'fuel_llegada' => '37', 'f_est' => '1.032'],
            ['fecha' => '2026-06-22', 'tipo_ref' => 'P PRIVADO', 'ruta' => 'SEGU-SEGU', 'hobbs' => '0.9', 'flight' => '0.8', 'fuel_salida' => '49', 'fuel_llegada' => '41', 'f_est' => '1.040'],
            ['fecha' => '2026-06-26', 'tipo_ref' => 'CHARTER', 'ruta' => 'SEGU-SECC', 'hobbs' => '1.6', 'flight' => '1.5', 'fuel_salida' => '60', 'fuel_llegada' => '42', 'f_est' => '0.926'],
            ['fecha' => '2026-06-30', 'tipo_ref' => 'P PRIVADO', 'ruta' => 'SEGU-MNV-SAV-SEGU', 'hobbs' => '2.8', 'flight' => '2.5', 'fuel_salida' => '60', 'fuel_llegada' => '35', 'f_est' => '1.035'],
            ['fecha' => '2026-07-01', 'tipo_ref' => 'P PRIVADO', 'ruta' => 'SEGU-MNV-SAV-SEGU', 'hobbs' => '2.9', 'flight' => '2.5', 'fuel_salida' => '60', 'fuel_llegada' => '31', 'f_est' => '1.019'],
            ['fecha' => '2026-07-02', 'tipo_ref' => 'P PRIVADO', 'ruta' => 'SEGU-MNV-SAV-SEGU', 'hobbs' => '3.0', 'flight' => '2.6', 'fuel_salida' => '60', 'fuel_llegada' => '29', 'f_est' => '1.004'],
            ['fecha' => '2026-07-03', 'tipo_ref' => 'P PRIVADO', 'ruta' => 'SEGU-SEGU', 'hobbs' => '1.5', 'flight' => '1.5', 'fuel_salida' => '60', 'fuel_llegada' => '42', 'f_est' => '0.868'],
            ['fecha' => '2026-07-07', 'tipo_ref' => 'P PRIVADO', 'ruta' => 'SEGU-SEGU', 'hobbs' => '1.3', 'flight' => '1.1', 'fuel_salida' => '60', 'fuel_llegada' => '48', 'f_est' => '1.061'],
            ['fecha' => '2026-07-09', 'tipo_ref' => 'P PRIVADO', 'ruta' => 'SEGU-SEGU', 'hobbs' => '2.2', 'flight' => '2.0', 'fuel_salida' => '41', 'fuel_llegada' => '20', 'f_est' => '1.001'],
            ['fecha' => '2026-07-15', 'tipo_ref' => 'PAQUETE HORAS', 'ruta' => 'SEGU-SEGU', 'hobbs' => '1.7', 'flight' => '1.6', 'fuel_salida' => '45', 'fuel_llegada' => '33', 'f_est' => '1.068'],
            ['fecha' => '2026-07-21', 'tipo_ref' => 'CHARTER', 'ruta' => 'SEGU-SERO-SEGU', 'hobbs' => '2.5', 'flight' => '2.1', 'fuel_salida' => '60', 'fuel_llegada' => '42', 'f_est' => '1.154'],
            ['fecha' => '2026-07-22', 'tipo_ref' => 'P HORAS', 'ruta' => 'SEGU-SEGU', 'hobbs' => '1.2', 'flight' => '1.0', 'fuel_salida' => '60', 'fuel_llegada' => '50', 'f_est' => '1.109'],
            ['fecha' => '2026-07-28', 'tipo_ref' => 'CHARTER', 'ruta' => 'SEGU-SEIM-SEGU', 'hobbs' => '1.2', 'flight' => '1.0', 'fuel_salida' => '60', 'fuel_llegada' => '49', 'f_est' => '1.074'],
            ['fecha' => '2026-07-30', 'tipo_ref' => 'CHARTER', 'ruta' => 'SEGU-SEIM-SEGU', 'hobbs' => '1.3', 'flight' => '1.1', 'fuel_salida' => '50', 'fuel_llegada' => '40', 'f_est' => '1.125'],
            ['fecha' => '2026-08-01', 'tipo_ref' => 'HORAS', 'ruta' => 'SEGU-SEGU', 'hobbs' => '1.7', 'flight' => '1.6', 'fuel_salida' => '60', 'fuel_llegada' => '44', 'f_est' => '0.982'],
            ['fecha' => '2026-08-02', 'tipo_ref' => 'CHARTER', 'ruta' => 'SEGU-SESA-SEGU', 'hobbs' => '1.8', 'flight' => '1.5', 'fuel_salida' => '60', 'fuel_llegada' => '45', 'f_est' => '1.109'],
            ['fecha' => '2026-08-04', 'tipo_ref' => 'CHEQUEO DGAC', 'ruta' => 'SEGU-SEGU', 'hobbs' => '2.1', 'flight' => '1.7', 'fuel_salida' => '60', 'fuel_llegada' => '41', 'f_est' => '1.100'],
            ['fecha' => '2026-08-06', 'tipo_ref' => 'HORAS', 'ruta' => 'SEGU-SEGU', 'hobbs' => '0.9', 'flight' => '0.8', 'fuel_salida' => '51', 'fuel_llegada' => '43', 'f_est' => '1.040'],
            ['fecha' => '2026-08-14', 'tipo_ref' => 'HORAS', 'ruta' => 'SEGU-SESA-SEGU', 'hobbs' => '2.2', 'flight' => '1.9', 'fuel_salida' => '50', 'fuel_llegada' => '33', 'f_est' => '1.108'],
        ];
    }
}
