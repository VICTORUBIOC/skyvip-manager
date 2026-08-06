<?php

namespace App\Services\Dashboard;

use App\Enums\Finance\FinancialCategory;
use App\Enums\Finance\FinancialEntrySource;
use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\FlightFinancialEntry;
use App\Models\CollectionPayment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

final readonly class ManagementDashboardQuery
{
    public function __construct(
        private DashboardMoney $money,
        private RevenueCostTrendQuery $trendQuery,
        private DashboardListsQuery $listsQuery,
        private FleetSummaryQuery $fleetSummaryQuery,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function get(int $trendDays = 7): array
    {
        $today = CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $yesterday = $today->subDay();

        $todayEntries = $this->financialEntriesForDay($today);
        $yesterdayEntries = $this->financialEntriesForDay($yesterday);

        $todayRevenue = $this->collectionsForDay($today);
        $yesterdayRevenue = $this->collectionsForDay($yesterday);
        $todayCosts = $this->sumCategory($todayEntries, FinancialCategory::DirectCost);
        $yesterdayCosts = $this->sumCategory($yesterdayEntries, FinancialCategory::DirectCost);
        $todayFuelCosts = $this->sumFuelCosts($todayEntries);
        $todayMargin = $todayRevenue - $todayCosts;
        $yesterdayMargin = $yesterdayRevenue - $yesterdayCosts;

        return [
            'title' => 'Dashboard Gerencia',
            'subtitle' => 'Ingresos, costos, margen provisional y operacion del dia.',
            'kpis' => [
                [
                    'label' => 'Facturación cobrada hoy',
                    'value' => $this->money->formatUsd($todayRevenue),
                    'meta' => $this->money->percentChange($todayRevenue, $yesterdayRevenue).' vs ayer',
                    'tone' => 'primary',
                    'icon' => 'heroicon-o-banknotes',
                    'trend_icon' => $todayRevenue >= $yesterdayRevenue ? 'heroicon-o-arrow-trending-up' : 'heroicon-o-arrow-trending-down',
                    'trend_tone' => $todayRevenue >= $yesterdayRevenue ? 'success' : 'danger',
                    'tooltip' => 'Representa exclusivamente cobros válidos con fecha real de cobro.',
                ],
                [
                    'label' => 'Costos directos hoy',
                    'value' => $this->money->formatUsd($todayCosts),
                    'meta' => 'Combustible '.$this->money->formatUsd($todayFuelCosts).' / '.$this->money->percentOf($todayFuelCosts, $todayCosts),
                    'tone' => 'warning',
                    'icon' => 'heroicon-o-fire',
                    'tooltip' => 'Incluye costos operativos directos registrados para vuelos del dia.',
                ],
                [
                    'label' => 'Margen directo hoy',
                    'value' => $this->money->formatUsd($todayMargin),
                    'meta' => $this->money->percentOf($todayMargin, max(1, $todayRevenue)).' margen / '.$this->money->percentChange($todayMargin, $yesterdayMargin).' vs ayer',
                    'tone' => $todayMargin >= 0 ? 'success' : 'danger',
                    'icon' => 'heroicon-o-chart-bar',
                    'tooltip' => 'Margen provisional basado en costos operativos directos.',
                ],
                [
                    'label' => 'Vuelos activos',
                    'value' => (string) $this->activeFlightsToday(),
                    'meta' => $this->scheduledToday().' programados / '.$this->pendingClosureToday().' pendientes de cierre',
                    'tone' => 'primary',
                    'icon' => 'heroicon-o-paper-airplane',
                    'tooltip' => 'Usa estados operativos equivalentes del MVP: programado, autorizado, en vuelo y aterrizado.',
                ],
            ],
            'primary_panel' => [
                'type' => 'trend',
                'title' => 'Ingresos, costos y margen',
                'range' => $trendDays,
                'trend' => $this->trendQuery->get($trendDays),
            ],
            'upcoming_flights' => $this->listsQuery->upcomingFlights(),
            'alerts' => $this->listsQuery->openAlerts(),
            'fleet' => $this->fleetSummaryQuery->get(),
        ];
    }

    /**
     * @return EloquentCollection<int, FlightFinancialEntry>
     */
    private function financialEntriesForDay(CarbonImmutable $day): EloquentCollection
    {
        return FlightFinancialEntry::query()
            ->with('flight')
            ->whereHas('flight', function ($query) use ($day): void {
                $start = $day->startOfDay()->utc();
                $end = $day->endOfDay()->utc();

                $query->whereBetween('scheduled_departure_at', [$start, $end])
                    ->orWhereBetween('actual_departure_at', [$start, $end])
                    ->orWhereBetween('operationally_closed_at', [$start, $end])
                    ->orWhereBetween('administratively_closed_at', [$start, $end]);
            })
            ->get();
    }

    private function collectionsForDay(CarbonImmutable $day): int
    {
        return CollectionPayment::query()->where('status', 'valid')->whereDate('paid_on', $day->toDateString())->get()
            ->sum(fn (CollectionPayment $payment): int => $this->money->centsFromDecimal((string) $payment->amount));
    }

    /**
     * @param  EloquentCollection<int, FlightFinancialEntry>  $entries
     */
    private function sumCategory(EloquentCollection $entries, FinancialCategory $category): int
    {
        return $entries
            ->where('category', $category)
            ->sum(fn (FlightFinancialEntry $entry): int => $this->money->centsFromDecimal((string) $entry->amount));
    }

    /**
     * @param  EloquentCollection<int, FlightFinancialEntry>  $entries
     */
    private function sumFuelCosts(EloquentCollection $entries): int
    {
        return $entries
            ->where('category', FinancialCategory::DirectCost)
            ->where('source', FinancialEntrySource::FuelConsumption)
            ->sum(fn (FlightFinancialEntry $entry): int => $this->money->centsFromDecimal((string) $entry->amount));
    }

    private function activeFlightsToday(): int
    {
        return Flight::query()
            ->whereDate('scheduled_departure_at', now(config('app.timezone'))->toDateString())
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

    private function scheduledToday(): int
    {
        return Flight::query()
            ->whereDate('scheduled_departure_at', now(config('app.timezone'))->toDateString())
            ->count();
    }

    private function pendingClosureToday(): int
    {
        return Flight::query()
            ->whereDate('scheduled_departure_at', now(config('app.timezone'))->toDateString())
            ->whereIn('status', [
                FlightStatus::PostFlight->value,
                FlightStatus::OperationallyClosed->value,
            ])
            ->count();
    }
}
