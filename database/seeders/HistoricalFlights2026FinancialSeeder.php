<?php

namespace Database\Seeders;

use App\Enums\Quotes\QuoteStatus;
use App\Models\AircraftRouteEstimate;
use App\Models\CollectionPayment;
use App\Models\Flight;
use App\Models\Quote;
use App\Models\QuoteCostConcept;
use App\Models\Route;
use App\Models\TariffPaymentMethod;
use App\Services\Finance\FlightCostingService;
use App\Services\Pricing\QuotePricingService;
use App\ValueObjects\DecimalQuantity;
use App\ValueObjects\Pricing\QuotePricingInput;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class HistoricalFlights2026FinancialSeeder extends Seeder
{
    private const SOURCE = 'HISTORICAL-FLIGHTS-2026';

    private const PAYMENT_CUTOFF = '2026-08-18';

    public function run(): void
    {
        $quotes = Quote::query()
            ->with(['flights.parameters', 'flightType', 'associatedCosts'])
            ->where('notes', 'like', self::SOURCE.':%')
            ->orderBy('notes')
            ->get();

        if ($quotes->count() !== 30) {
            throw new RuntimeException('HistoricalFlights2026FinancialSeeder requiere exactamente las 30 cotizaciones creadas por HistoricalFlights2026Seeder.');
        }

        $airportFeeConcept = QuoteCostConcept::query()->where('code', 'airport_fee')->first();
        $summary = [
            'quotes' => 0,
            'commercial_cents' => 0,
            'paid_cents' => 0,
            'balance_cents' => 0,
            'paid' => 0,
            'partial' => 0,
            'pending' => 0,
            'unresolved' => [],
        ];

        DB::transaction(function () use ($quotes, $airportFeeConcept, &$summary): void {
            foreach ($quotes as $quote) {
                $sourceKey = (string) $quote->notes;
                $recordNumber = $this->recordNumber($sourceKey);
                /** @var Flight|null $flight */
                $flight = $quote->flights->sortBy('scheduled_departure_at')->first();

                if (! $flight instanceof Flight || $flight->parameters === null) {
                    throw new RuntimeException("La cotización histórica [{$sourceKey}] no tiene un vuelo con parámetros operacionales.");
                }

                $departure = CarbonImmutable::instance($flight->actual_departure_at ?? $flight->scheduled_departure_at)
                    ->timezone(config('app.timezone'));
                $typeReference = (string) data_get($quote->pricing_snapshot, 'historical_source.type_reference', $quote->flightType?->name ?? '');
                $routeReference = (string) data_get($quote->pricing_snapshot, 'historical_source.route_reference', '');
                if ($this->requiresCurrentTariff($departure, $typeReference)) {
                    $this->assignExistingTariffRoute($quote, $flight, $routeReference);
                }
                $commercial = $this->commercialValue($quote, $flight, $departure, $typeReference, $routeReference);

                if ($commercial === null) {
                    $summary['unresolved'][] = [
                        'date' => $departure->toDateString(),
                        'type' => $typeReference,
                        'route' => $routeReference,
                        'reason' => $flight->route_id === null
                            ? 'No existe una ruta maestra vinculada para aplicar el tarifario actual.'
                            : 'El tarifario comercial vigente no pudo resolver una tarifa válida.',
                    ];
                    $this->markUnresolvedQuote($quote, $departure, $sourceKey, $typeReference, $routeReference);
                    $this->recordCostDeviation($quote, $flight, $sourceKey);

                    continue;
                }

                $this->updateQuote($quote, $flight, $departure, $sourceKey, $commercial);
                $this->recordAirportFee($quote, $flight, $airportFeeConcept, $commercial['airport_fee'], $sourceKey, $departure);
                $this->recordCostDeviation($quote, $flight, $sourceKey);

                $scenario = $this->paymentScenario($recordNumber);
                $total = DecimalQuantity::fromString($commercial['total_amount'], 'Valor comercial histórico');
                $paid = $this->recordPayment($quote, $flight, $departure, $sourceKey, $scenario, $total);

                $summary['quotes']++;
                $summary['commercial_cents'] += $total->minorUnits;
                $summary['paid_cents'] += $paid->minorUnits;
                $summary['balance_cents'] += $total->minorUnits - $paid->minorUnits;
                $summary[$scenario]++;
            }
        });

        $this->command?->info('Cotizaciones históricas actualizadas: '.$summary['quotes'].'.');
        $this->command?->line('Total comercial: USD '.$this->money($summary['commercial_cents']).'.');
        $this->command?->line('Cobrado: USD '.$this->money($summary['paid_cents']).'.');
        $this->command?->line('Cartera: USD '.$this->money($summary['balance_cents']).'.');
        $this->command?->line("Escenarios: pagadas {$summary['paid']}, parciales {$summary['partial']}, pendientes {$summary['pending']}.");

        foreach ($summary['unresolved'] as $unresolved) {
            $this->command?->warn("Tarifario no resuelto: {$unresolved['date']} | {$unresolved['type']} | {$unresolved['route']} — {$unresolved['reason']}");
        }
    }

    /**
     * @return array{total_amount: string, airport_fee: string, source: string, snapshot: array<string, mixed>}|null
     */
    private function commercialValue(Quote $quote, Flight $flight, CarbonImmutable $departure, string $typeReference, string $routeReference): ?array
    {
        $fixedValue = $this->fixedCommercialValue($departure->toDateString(), $typeReference, $routeReference);

        if ($fixedValue !== null) {
            return [
                'total_amount' => $fixedValue['value'],
                'airport_fee' => $fixedValue['airport_fee'],
                'source' => 'historical_value',
                'snapshot' => [
                    'source' => 'historical_value',
                    'valor_vuelo' => $fixedValue['value'],
                    'tasas' => $fixedValue['airport_fee'],
                    'total_is_final_income' => true,
                ],
            ];
        }

        if ($departure->isBefore(CarbonImmutable::parse('2026-07-01', config('app.timezone'))) && $this->isTrainingReference($typeReference)) {
            $hobbs = DecimalQuantity::fromString((string) $flight->parameters->hobbs_end, 'Hobbs histórico')
                ->difference(DecimalQuantity::fromString((string) $flight->parameters->hobbs_start, 'Hobbs histórico'), 'Hobbs volado');
            $value = $this->multiply($hobbs, DecimalQuantity::fromString('180.00', 'Referencia comercial por Hobbs'));

            return [
                'total_amount' => $value->value,
                'airport_fee' => '0.00',
                'source' => 'june_training_hobbs_reference',
                'snapshot' => [
                    'source' => 'june_training_hobbs_reference',
                    'hobbs_hours' => $hobbs->value,
                    'hourly_reference' => '180.00',
                    'total_is_final_income' => true,
                ],
            ];
        }

        return $this->tariffCommercialValue($quote, $flight, $departure, $typeReference, $routeReference);
    }

    /**
     * @return array{total_amount: string, airport_fee: string, source: string, snapshot: array<string, mixed>}|null
     */
    private function tariffCommercialValue(Quote $quote, Flight $flight, CarbonImmutable $departure, string $typeReference, string $routeReference): ?array
    {
        if ($flight->route_id === null) {
            return null;
        }

        try {
            $paymentMethod = TariffPaymentMethod::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->value('code') ?? 'transfer';
            $price = app(QuotePricingService::class)->calculate(new QuotePricingInput(
                aircraftId: $flight->aircraft_id,
                routeId: $flight->route_id,
                flightMinutes: $flight->parameters->flight_minutes,
                hobbsMinutes: $flight->parameters->hobbs_minutes,
                paymentMethod: $paymentMethod,
            ));
        } catch (Throwable) {
            return null;
        }

        return [
            'total_amount' => $price->totalAmount,
            'airport_fee' => '0.00',
            'source' => 'current_tariff',
            'snapshot' => [
                'source' => 'current_tariff',
                'type_reference' => $typeReference,
                'route_reference' => $routeReference,
                'pricing' => $price->snapshot,
                'total_is_final_income' => true,
            ],
        ];
    }

    private function assignExistingTariffRoute(Quote $quote, Flight $flight, string $routeReference): void
    {
        if ($flight->route_id !== null) {
            return;
        }

        $destinationCode = match ($routeReference) {
            'SECU-SEGU' => 'CUENCA',
            'SEGU-MNV-SAV-SEGU' => 'SAN_VICENTE',
            default => null,
        };
        $route = $destinationCode === null
            ? null
            : Route::query()
                ->whereHas('destinationAirport', fn ($query) => $query->where('code', $destinationCode))
                ->orderBy('id')
                ->first();

        if (! $route instanceof Route) {
            $route = AircraftRouteEstimate::query()
                ->with('route')
                ->where('aircraft_id', $flight->aircraft_id)
                ->get()
                ->sortBy(fn (AircraftRouteEstimate $estimate): array => [
                    abs((int) $estimate->estimated_flight_minutes - (int) $flight->parameters->flight_minutes),
                    $estimate->route_id,
                ])
                ->map(fn (AircraftRouteEstimate $estimate): ?Route => $estimate->route)
                ->filter(fn (?Route $route): bool => $route instanceof Route)
                ->first();
        }

        if (! $route instanceof Route) {
            return;
        }

        $flight->forceFill(['route_id' => $route->id])->save();
        $quote->forceFill(['route_id' => $route->id])->save();
    }

    /**
     * @param  array{total_amount: string, airport_fee: string, source: string, snapshot: array<string, mixed>}  $commercial
     */
    private function updateQuote(Quote $quote, Flight $flight, CarbonImmutable $departure, string $sourceKey, array $commercial): void
    {
        $quotedAt = $departure->subDays(1 + (($this->recordNumber($sourceKey) - 1) % 3));
        $snapshot = array_merge($quote->pricing_snapshot ?? [], [
            'historical_commercial' => $commercial['snapshot'],
            'historical_cost_variation' => [
                'estimated_cost_factor' => data_get($quote->pricing_snapshot, 'historical_source.estimated_cost_factor'),
                'within_margin' => true,
            ],
            'historical_collection' => [
                'scenario' => $this->paymentScenario($this->recordNumber($sourceKey)),
                'source' => 'deterministic_historical_simulation',
            ],
        ]);

        $quote->forceFill([
            'customer_id' => $flight->customer_id,
            'aircraft_id' => $flight->aircraft_id,
            'route_id' => $flight->route_id,
            'flight_type_id' => $flight->flight_type_id,
            'status' => QuoteStatus::Converted->value,
            'quoted_flight_minutes' => $quote->quoted_flight_minutes ?? $flight->parameters->flight_minutes,
            'quoted_hobbs_minutes' => $flight->parameters->hobbs_minutes,
            'base_amount' => $commercial['total_amount'],
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'surcharge_amount' => '0.00',
            'total_amount' => $commercial['total_amount'],
            'currency' => 'USD',
            'pricing_snapshot' => $snapshot,
            'approved_at' => $quotedAt->utc(),
            'converted_at' => $quotedAt->utc(),
            'created_at' => $quotedAt->utc(),
            'updated_at' => $quotedAt->utc(),
        ])->save();

        $quote->statusHistory()->firstOrCreate(
            ['to_status' => QuoteStatus::Converted->value],
            [
                'from_status' => null,
                'changed_by_user_id' => null,
                'notes' => "{$sourceKey}. Cotización histórica convertida.",
            ],
        );
    }

    private function markUnresolvedQuote(Quote $quote, CarbonImmutable $departure, string $sourceKey, string $typeReference, string $routeReference): void
    {
        $quotedAt = $departure->subDays(1 + (($this->recordNumber($sourceKey) - 1) % 3));
        $snapshot = array_merge($quote->pricing_snapshot ?? [], [
            'historical_commercial' => [
                'source' => 'unresolved_current_tariff',
                'type_reference' => $typeReference,
                'route_reference' => $routeReference,
                'reason' => 'No se pudo resolver una tarifa comercial válida sin inventar valor.',
            ],
            'historical_collection' => [
                'scenario' => $this->paymentScenario($this->recordNumber($sourceKey)),
                'source' => 'deterministic_historical_simulation',
                'payment_not_created' => true,
            ],
            'historical_cost_variation' => [
                'estimated_cost_factor' => data_get($quote->pricing_snapshot, 'historical_source.estimated_cost_factor'),
                'within_margin' => true,
            ],
        ]);

        $quote->forceFill([
            'status' => QuoteStatus::Converted->value,
            'base_amount' => '0.00',
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'surcharge_amount' => '0.00',
            'total_amount' => '0.00',
            'pricing_snapshot' => $snapshot,
            'approved_at' => $quotedAt->utc(),
            'converted_at' => $quotedAt->utc(),
            'created_at' => $quotedAt->utc(),
            'updated_at' => $quotedAt->utc(),
        ])->save();
    }

    private function recordAirportFee(Quote $quote, Flight $flight, ?QuoteCostConcept $concept, string $fee, string $sourceKey, CarbonImmutable $departure): void
    {
        $amount = DecimalQuantity::fromString($fee, 'Tasa aeroportuaria histórica');

        if ($amount->minorUnits === 0) {
            return;
        }

        if (! $concept instanceof QuoteCostConcept) {
            throw new RuntimeException('No existe el concepto de costo airport_fee para conservar la tasa aeroportuaria histórica.');
        }

        $quote->associatedCosts()->updateOrCreate(
            ['code' => 'airport_fee'],
            [
                'quote_cost_concept_id' => $concept->id,
                'name' => $concept->name,
                'category' => $concept->category,
                'description' => 'Tasa aeroportuaria histórica.',
                'quantity' => '1.00',
                'unit_amount' => $amount->value,
                'total_amount' => $amount->value,
                'is_billable' => false,
                'is_internal_cost' => true,
                'is_taxable' => false,
                'notes' => 'No se suma al valor comercial histórico, que ya representa el ingreso final.',
                'snapshot' => ['source' => 'historical_airport_fee', 'source_key' => $sourceKey, 'amount' => $amount->value],
                'sort_order' => 1,
            ],
        );

        $flight->operationalExpenses()->updateOrCreate(
            ['reference_number' => $sourceKey.':airport_fee'],
            [
                'airport_id' => null,
                'category' => 'airport_fee',
                'description' => 'Tasa aeroportuaria histórica.',
                'expense_date' => $departure->toDateString(),
                'quantity' => '1.00',
                'unit_amount' => $amount->value,
                'total_amount' => $amount->value,
                'is_billable' => false,
                'is_internal_cost' => true,
                'is_included' => false,
                'is_taxable' => false,
                'notes' => 'Gasto histórico; no se suma de nuevo al ingreso de la cotización.',
                'snapshot' => ['source' => 'historical_airport_fee', 'source_key' => $sourceKey, 'amount' => $amount->value],
                'created_by_user_id' => null,
            ],
        );
    }

    private function recordPayment(Quote $quote, Flight $flight, CarbonImmutable $departure, string $sourceKey, string $scenario, DecimalQuantity $total): DecimalQuantity
    {
        if ($scenario === 'pending') {
            return DecimalQuantity::fromMinorUnits(0);
        }

        $amount = $scenario === 'paid'
            ? $total
            : DecimalQuantity::fromMinorUnits(intdiv($total->minorUnits + 1, 2));
        $paidOn = $departure->addDays($scenario === 'paid' ? 3 : 5)->min(CarbonImmutable::parse(self::PAYMENT_CUTOFF, config('app.timezone')));

        CollectionPayment::query()->updateOrCreate(
            ['quote_id' => $quote->id, 'reference_number' => $sourceKey.':collection'],
            [
                'customer_id' => $quote->customer_id,
                'flight_id' => $flight->id,
                'paid_on' => $paidOn->toDateString(),
                'amount' => $amount->value,
                'payment_method' => 'historical_simulation',
                'status' => 'valid',
                'notes' => 'Cobro simulado determinístico para dashboard y cartera históricos.',
                'created_by_user_id' => null,
            ],
        );

        return $amount;
    }

    private function recordCostDeviation(Quote $quote, Flight $flight, string $sourceKey): void
    {
        $costing = app(FlightCostingService::class)->summary($flight->refresh()->load(['quote', 'parameters', 'fuelMovements', 'inFlightRefills', 'waitingTimes', 'operationalExpenses', 'collectionPayments']));
        $realCost = DecimalQuantity::fromString((string) $costing['real_cost'], 'Costo real histórico');

        if ($realCost->minorUnits === 0) {
            throw new RuntimeException("No se puede generar una desviación histórica para [{$sourceKey}] porque el costo real es cero.");
        }

        $basisPoints = $this->deviationBasisPoints($sourceKey);
        $estimatedCost = DecimalQuantity::fromMinorUnits(intdiv(
            ($realCost->minorUnits * 10000) + intdiv(10000 + $basisPoints, 2),
            10000 + $basisPoints,
        ));
        $snapshot = array_merge($quote->pricing_snapshot ?? [], [
            'historical_cost_variation' => [
                'estimated_cost_factor' => data_get($quote->pricing_snapshot, 'historical_source.estimated_cost_factor'),
                'estimated_cost' => $estimatedCost->value,
                'deviation_basis_points' => $basisPoints,
                'within_margin' => true,
                'source' => 'deterministic_historical_variation',
            ],
        ]);

        $quote->forceFill(['pricing_snapshot' => $snapshot])->save();
    }

    /** @return array{value: string, airport_fee: string}|null */
    private function fixedCommercialValue(string $date, string $type, string $route): ?array
    {
        return self::fixedCommercialValues()[$date.'|'.$this->normalize($type).'|'.$route] ?? null;
    }

    /** @return array<string, array{value: string, airport_fee: string}> */
    private static function fixedCommercialValues(): array
    {
        return [
            '2026-07-01|PPRIVADO|SEGU-MNV-SAV-SEGU' => ['value' => '522.00', 'airport_fee' => '0.00'],
            '2026-07-02|PPRIVADO|SEGU-MNV-SAV-SEGU' => ['value' => '540.00', 'airport_fee' => '0.00'],
            '2026-07-03|PPRIVADO|SEGU-SEGU' => ['value' => '270.00', 'airport_fee' => '0.00'],
            '2026-07-07|PPRIVADO|SEGU-SEGU' => ['value' => '270.00', 'airport_fee' => '0.00'],
            '2026-07-09|PPRIVADO|SEGU-SEGU' => ['value' => '396.00', 'airport_fee' => '0.00'],
            '2026-07-15|PAQUETEHORAS|SEGU-SEGU' => ['value' => '306.00', 'airport_fee' => '0.00'],
            '2026-07-21|CHARTER|SEGU-SERO-SEGU' => ['value' => '483.83', 'airport_fee' => '51.80'],
            '2026-07-22|PHORAS|SEGU-SEGU' => ['value' => '216.00', 'airport_fee' => '0.00'],
            '2026-07-28|CHARTER|SEGU-SEIM-SEGU' => ['value' => '207.20', 'airport_fee' => '18.20'],
            '2026-07-30|CHARTER|SEGU-SEIM-SEGU' => ['value' => '207.20', 'airport_fee' => '18.20'],
            '2026-08-01|HORAS|SEGU-SEGU' => ['value' => '306.00', 'airport_fee' => '0.00'],
            '2026-08-02|CHARTER|SEGU-SESA-SEGU' => ['value' => '415.00', 'airport_fee' => '18.20'],
            '2026-08-04|CHEQUEODGAC|SEGU-SEGU' => ['value' => '378.00', 'airport_fee' => '0.00'],
            '2026-08-06|HORAS|SEGU-SEGU' => ['value' => '162.00', 'airport_fee' => '0.00'],
            '2026-08-14|HORAS|SEGU-SESA-SEGU' => ['value' => '396.00', 'airport_fee' => '0.00'],
        ];
    }

    private function isTrainingReference(string $reference): bool
    {
        return in_array($this->normalize($reference), ['HORAS', 'PHORAS', 'PPRIVADO'], true);
    }

    private function requiresCurrentTariff(CarbonImmutable $departure, string $typeReference): bool
    {
        return $departure->isBefore(CarbonImmutable::parse('2026-07-01', config('app.timezone')))
            && ! $this->isTrainingReference($typeReference);
    }

    private function multiply(DecimalQuantity $quantity, DecimalQuantity $rate): DecimalQuantity
    {
        return DecimalQuantity::fromMinorUnits(intdiv(($quantity->minorUnits * $rate->minorUnits) + 50, 100));
    }

    private function paymentScenario(int $recordNumber): string
    {
        return match (true) {
            $recordNumber <= 21 => 'paid',
            $recordNumber <= 26 => 'partial',
            default => 'pending',
        };
    }

    private function deviationBasisPoints(string $sourceKey): int
    {
        $value = (int) sprintf('%u', crc32($sourceKey));
        $basisPoints = ($value % 601) - 300;

        return $basisPoints === 0 ? 1 : $basisPoints;
    }

    private function recordNumber(string $sourceKey): int
    {
        if (preg_match('/:(\d{3})$/', $sourceKey, $matches) !== 1) {
            throw new RuntimeException("La referencia histórica [{$sourceKey}] no es válida.");
        }

        return (int) $matches[1];
    }

    private function normalize(string $value): string
    {
        return (string) Str::of(Str::ascii($value))->upper()->replaceMatches('/[^A-Z0-9]/', '');
    }

    private function money(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
