<?php

namespace App\Services\Dashboard;

use App\Enums\Flights\FlightStatus;
use App\Enums\Quotes\QuoteStatus;
use App\Models\CollectionPayment;
use App\Models\Flight;
use App\Models\FlightParameter;
use App\Models\Quote;
use App\ValueObjects\DashboardPeriod;
use Illuminate\Support\Facades\DB;

final readonly class ManagementDashboardQuery
{
    public function __construct(
        private DashboardMoney $money,
        private QuoteCollectionTrendQuery $quoteCollectionTrend,
        private FuelConsumptionTrendQuery $fuelTrendQuery,
        private FlightVariationTrendQuery $flightVariationTrendQuery,
        private DashboardListsQuery $listsQuery,
        private FleetSummaryQuery $fleetSummaryQuery,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function get(?DashboardPeriod $period = null, ?int $flightVariationAircraftId = null): array
    {
        $period ??= DashboardPeriod::fromInput('day', DashboardPeriod::defaultInputFor('day'));
        $fleet = $this->fleetSummaryQuery->get();

        return [
            'title' => 'Dashboard Gerencia',
            'subtitle' => 'Cobros, conversión comercial y operación del período seleccionado.',
            'period_filter' => ['enabled' => true, 'label' => $period->label()],
            'kpis' => $this->managementKpis($period),
            'primary_panel' => [
                'type' => 'quote_collection_trend',
                'title' => 'Cotizaciones, cobros y cartera',
                'range' => $period->days(),
                'trend' => $this->quoteCollectionTrend->get($period),
            ],
            'upcoming_flights' => $this->listsQuery->upcomingFlights(),
            'alerts' => $this->listsQuery->openAlerts(),
            'fuel_consumption' => $this->fuelTrendQuery->get($period),
            'flight_variations' => $this->flightVariationTrendQuery->get($period, $flightVariationAircraftId),
            'flight_variation_aircraft' => $fleet['filters'],
            'fleet' => $fleet,
        ];
    }

    /**
     * @return list<array{label: string, value: string, unit: string, min: int, max: int, percentage: int, tone: string, meta: string, icon: string, target: string}>
     */
    private function managementKpis(DashboardPeriod $period): array
    {
        $range = [
            'start' => $period->startsAt,
            'end' => $period->endsAt,
        ];
        $targets = config('skyvip.dashboard.management_targets', []);
        $collectedTarget = $this->money->centsFromDecimal((string) ($targets['collected_values'] ?? '20000.00'));
        $convertedTarget = $this->money->centsFromDecimal((string) ($targets['converted_quotes'] ?? '30000.00'));
        $completedTarget = (int) ($targets['completed_flights'] ?? 50);
        $flightHoursTarget = $this->money->centsFromDecimal((string) ($targets['flight_hours'] ?? '100.00'));
        $collected = $this->money->centsFromDecimal((string) CollectionPayment::query()
            ->valid()
            ->whereBetween('paid_on', [$range['start']->toDateString(), $range['end']->toDateString()])
            ->sum('amount'));
        $converted = $this->money->centsFromDecimal((string) Quote::query()
            ->where('status', QuoteStatus::Converted->value)
            ->whereBetween('converted_at', [$range['start']->utc(), $range['end']->utc()])
            ->sum('total_amount'));
        $completedFlights = Flight::query()
            ->whereIn('status', [
                FlightStatus::OperationallyClosed->value,
                FlightStatus::Closed->value,
            ])
            ->whereBetween(DB::raw('coalesce(operationally_closed_at, administratively_closed_at)'), [$range['start']->utc(), $range['end']->utc()])
            ->count();
        $flightMinutes = (int) FlightParameter::query()
            ->join('flights', 'flights.id', '=', 'flight_parameters.flight_id')
            ->whereIn('flights.status', [
                FlightStatus::OperationallyClosed->value,
                FlightStatus::Closed->value,
            ])
            ->whereBetween(DB::raw('coalesce(flights.operationally_closed_at, flights.administratively_closed_at)'), [$range['start']->utc(), $range['end']->utc()])
            ->whereNotNull('flight_parameters.flight_minutes')
            ->sum('flight_parameters.flight_minutes');
        $flightHours = intdiv($flightMinutes * 100, 60);

        return [
            $this->gaugeKpi('Vuelos completados', (string) $completedFlights, 'vuelos', $completedFlights, $completedTarget, $completedTarget, 'Cierres operacionales y administrativos del período seleccionado', 'heroicon-o-paper-airplane', $completedTarget.' vuelos'),
            $this->gaugeKpi('Valores cobrados', $this->formatMoney($collected), 'USD', $collected, $collectedTarget, intdiv($collectedTarget, 100), 'Cobros válidos recibidos en el período seleccionado', 'heroicon-o-banknotes', $this->formatMoney($collectedTarget)),
            $this->gaugeKpi('Cotizaciones convertidas', $this->formatMoney($converted), 'USD', $converted, $convertedTarget, intdiv($convertedTarget, 100), 'Valor comercial convertido en el período seleccionado', 'heroicon-o-document-check', $this->formatMoney($convertedTarget)),
            $this->gaugeKpi('Horas Flight', $this->formatHours($flightHours), 'h', $flightHours, $flightHoursTarget, intdiv($flightHoursTarget, 100), 'Horas Flight reales de vuelos completados en el período seleccionado', 'heroicon-o-clock', $this->formatHours($flightHoursTarget).' h'),
        ];
    }

    /**
     * @return array{label: string, value: string, unit: string, min: int, max: int, percentage: int, tone: string, meta: string, icon: string, target: string}
     */
    private function gaugeKpi(string $label, string $value, string $unit, int $actual, int $target, int $displayMax, string $meta, string $icon, string $formattedTarget): array
    {
        $percentage = $target === 0 ? 0 : min(100, intdiv($actual * 100, $target));

        return [
            'label' => $label,
            'value' => $value,
            'unit' => $unit,
            'min' => 0,
            'max' => $displayMax,
            'percentage' => $percentage,
            'tone' => match (true) {
                $percentage >= 100 => 'success',
                $percentage >= 75 => 'primary',
                $percentage >= 50 => 'warning',
                default => 'danger',
            },
            'meta' => $meta,
            'icon' => $icon,
            'target' => $formattedTarget,
        ];
    }

    private function formatMoney(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = (string) abs($cents);
        $whole = str_pad(substr($absolute, 0, -2), 1, '0', STR_PAD_LEFT);
        $fraction = str_pad(substr($absolute, -2), 2, '0', STR_PAD_LEFT);

        return '$ '.$sign.$this->groupThousands($whole).','.$fraction;
    }

    private function formatHours(int $hundredths): string
    {
        $tenths = intdiv($hundredths + 5, 10);
        $whole = intdiv($tenths, 10);
        $fraction = $tenths % 10;

        return $fraction === 0 ? (string) $whole : $whole.','.$fraction;
    }

    private function groupThousands(string $value): string
    {
        return implode('.', array_reverse(str_split(strrev($value), 3)));
    }

}
