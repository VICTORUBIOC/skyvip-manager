<?php

namespace App\Services\Dashboard;

use App\Enums\Flights\FlightStatus;
use App\Models\CollectionPayment;
use App\Models\Flight;
use App\Services\Finance\OperationalCostPeriodQuery;
use App\ValueObjects\DashboardPeriod;

final readonly class ManagementDashboardQuery
{
    public function __construct(
        private DashboardMoney $money,
        private RevenueCostTrendQuery $trendQuery,
        private OperationalCostPeriodQuery $operationalCosts,
        private FuelConsumptionTrendQuery $fuelTrendQuery,
        private FlightVariationTrendQuery $flightVariationTrendQuery,
        private DashboardListsQuery $listsQuery,
        private FleetSummaryQuery $fleetSummaryQuery,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function get(?DashboardPeriod $period = null): array
    {
        $period ??= DashboardPeriod::fromInput('day', DashboardPeriod::defaultInputFor('day'));
        $previousPeriod = DashboardPeriod::fromInput(
            $period->mode,
            match ($period->mode) {
                'week' => $period->startsAt->subWeek()->format('o-\\WW'),
                'month' => $period->startsAt->subMonth()->format('Y-m'),
                default => $period->startsAt->subDay()->toDateString(),
            },
        );

        $periodCostRecords = $this->operationalCosts->get($period);
        $previousPeriodCostRecords = $this->operationalCosts->get($previousPeriod);

        $periodRevenue = $this->collectionsForPeriod($period);
        $previousPeriodRevenue = $this->collectionsForPeriod($previousPeriod);
        $periodCosts = $periodCostRecords->sum('cost_cents');
        $previousPeriodCosts = $previousPeriodCostRecords->sum('cost_cents');
        $periodFuelCosts = $periodCostRecords->sum('additional_fuel_cents');
        $periodMargin = $periodRevenue - $periodCosts;
        $previousPeriodMargin = $previousPeriodRevenue - $previousPeriodCosts;
        $periodTitle = $period->mode === 'day' && $period->startsAt->isToday()
            ? 'hoy'
            : 'del período';

        return [
            'title' => 'Dashboard Gerencia',
            'subtitle' => 'Cobros válidos, costo operacional real y margen del período seleccionado.',
            'period_filter' => ['enabled' => true, 'label' => $period->label()],
            'kpis' => [
                [
                    'label' => 'Facturación cobrada '.$periodTitle,
                    'value' => $this->money->formatUsd($periodRevenue),
                    'meta' => $this->money->percentChange($periodRevenue, $previousPeriodRevenue).' vs período anterior',
                    'tone' => 'primary',
                    'icon' => 'heroicon-o-banknotes',
                    'trend_icon' => $periodRevenue >= $previousPeriodRevenue ? 'heroicon-o-arrow-trending-up' : 'heroicon-o-arrow-trending-down',
                    'trend_tone' => $periodRevenue >= $previousPeriodRevenue ? 'success' : 'danger',
                    'tooltip' => 'Representa exclusivamente cobros válidos con fecha real de cobro.',
                ],
                [
                    'label' => 'Costos operacionales '.$periodTitle,
                    'value' => $this->money->formatUsd($periodCosts),
                    'meta' => 'Combustible estándar incluido / '.$this->money->formatUsd($periodFuelCosts).' refills adicionales',
                    'tone' => 'warning',
                    'icon' => 'heroicon-o-fire',
                    'tooltip' => 'Incluye costo por hora Flight, esperas, gastos internos y refills adicionales, sin duplicarlos.',
                ],
                [
                    'label' => 'Margen operativo '.$periodTitle,
                    'value' => $this->money->formatUsd($periodMargin),
                    'meta' => $this->money->percentOf($periodMargin, max(1, $periodRevenue)).' margen / '.$this->money->percentChange($periodMargin, $previousPeriodMargin).' vs período anterior',
                    'tone' => $periodMargin >= 0 ? 'success' : 'danger',
                    'icon' => 'heroicon-o-chart-bar',
                    'tooltip' => 'Cobros válidos menos costo operacional real del mismo período.',
                ],
                [
                    'label' => 'Vuelos activos',
                    'value' => (string) $this->activeFlightsForPeriod($period),
                    'meta' => $this->scheduledForPeriod($period).' programados / '.$this->pendingClosureForPeriod($period).' pendientes de cierre',
                    'tone' => 'primary',
                    'icon' => 'heroicon-o-paper-airplane',
                    'tooltip' => 'Usa estados operativos equivalentes del MVP: programado, autorizado, en vuelo y aterrizado.',
                ],
            ],
            'primary_panel' => [
                'type' => 'trend',
                'title' => 'Ingresos, costos y margen',
                'range' => $period->days(),
                'trend' => $this->trendQuery->get($period),
            ],
            'upcoming_flights' => $this->listsQuery->upcomingFlights(),
            'alerts' => $this->listsQuery->openAlerts(),
            'fuel_consumption' => $this->fuelTrendQuery->get($period),
            'flight_variations' => $this->flightVariationTrendQuery->get($period),
            'fleet' => $this->fleetSummaryQuery->get(),
        ];
    }

    private function collectionsForPeriod(DashboardPeriod $period): int
    {
        return CollectionPayment::query()
            ->where('status', 'valid')
            ->whereNull('voided_at')
            ->whereBetween('paid_on', [$period->startsAt->toDateString(), $period->endsAt->toDateString()])
            ->get()
            ->sum(fn (CollectionPayment $payment): int => $this->money->centsFromDecimal((string) $payment->amount));
    }

    private function activeFlightsForPeriod(DashboardPeriod $period): int
    {
        return Flight::query()
            ->whereBetween('scheduled_departure_at', [$period->startsAt->utc(), $period->endsAt->utc()])
            ->whereIn('status', [
                FlightStatus::Scheduled->value,
                FlightStatus::PreFlight->value,
                FlightStatus::Authorized->value,
                FlightStatus::InFlight->value,
                FlightStatus::Landed->value,
                FlightStatus::PostFlight->value,
            ])
            ->count();
    }

    private function scheduledForPeriod(DashboardPeriod $period): int
    {
        return Flight::query()
            ->whereBetween('scheduled_departure_at', [$period->startsAt->utc(), $period->endsAt->utc()])
            ->count();
    }

    private function pendingClosureForPeriod(DashboardPeriod $period): int
    {
        return Flight::query()
            ->whereBetween('scheduled_departure_at', [$period->startsAt->utc(), $period->endsAt->utc()])
            ->whereIn('status', [
                FlightStatus::PostFlight->value,
                FlightStatus::OperationallyClosed->value,
            ])
            ->count();
    }
}
