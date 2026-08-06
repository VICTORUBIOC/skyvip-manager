<?php

namespace App\Services\Dashboard;

use App\Enums\Finance\FinancialCategory;
use App\Enums\Finance\FinancialEntrySource;
use App\Models\FlightFinancialEntry;
use App\Models\CollectionPayment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final readonly class RevenueCostTrendQuery
{
    public function __construct(private DashboardMoney $money) {}

    /**
     * @return array{range: int, days: array<int, array<string, int|string>>, max_cents: int}
     */
    public function get(int $days = 7): array
    {
        $range = in_array($days, [7, 30], true) ? $days : 7;
        $today = CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $start = $today->subDays($range - 1);

        $entries = FlightFinancialEntry::query()
            ->with('flight')
            ->whereHas('flight', function ($query) use ($start, $today): void {
                $query
                    ->whereBetween('scheduled_departure_at', [$start->startOfDay()->utc(), $today->endOfDay()->utc()])
                    ->orWhereBetween('actual_departure_at', [$start->startOfDay()->utc(), $today->endOfDay()->utc()])
                    ->orWhereBetween('operationally_closed_at', [$start->startOfDay()->utc(), $today->endOfDay()->utc()])
                    ->orWhereBetween('administratively_closed_at', [$start->startOfDay()->utc(), $today->endOfDay()->utc()]);
            })
            ->get();
        $collections = CollectionPayment::query()->where('status', 'valid')->whereBetween('paid_on', [$start->toDateString(), $today->toDateString()])->get();

        $daysData = collect(range(0, $range - 1))
            ->map(fn (int $offset): CarbonImmutable => $start->addDays($offset))
            ->map(function (CarbonImmutable $day) use ($entries, $collections): array {
                $dayEntries = $this->entriesForOperationalDay($entries, $day);
                $revenue = $collections->filter(fn (CollectionPayment $payment): bool => $payment->paid_on?->toDateString() === $day->toDateString())
                    ->sum(fn (CollectionPayment $payment): int => $this->money->centsFromDecimal((string) $payment->amount));
                $costs = $this->sumCategory($dayEntries, FinancialCategory::DirectCost);
                $margin = $revenue - $costs;

                return [
                    'label' => $day->format('d/m'),
                    'revenue_cents' => $revenue,
                    'cost_cents' => $costs,
                    'margin_cents' => $margin,
                    'revenue' => $this->money->formatUsd($revenue),
                    'costs' => $this->money->formatUsd($costs),
                    'margin' => $this->money->formatUsd($margin),
                ];
            })
            ->values();

        $max = max(1, ...$daysData->flatMap(fn (array $day): array => [
            $day['revenue_cents'],
            $day['cost_cents'],
            abs($day['margin_cents']),
        ])->all());

        return [
            'range' => $range,
            'days' => $daysData
                ->map(fn (array $day): array => $day + [
                    'revenue_height' => max(4, intdiv((int) $day['revenue_cents'] * 100, $max)),
                    'cost_height' => max(4, intdiv((int) $day['cost_cents'] * 100, $max)),
                    'margin_height' => max(4, intdiv(abs((int) $day['margin_cents']) * 100, $max)),
                    'margin_opacity' => (string) (max(25, max(4, intdiv(abs((int) $day['margin_cents']) * 100, $max))) / 100),
                ])
                ->all(),
            'max_cents' => $max,
        ];
    }

    /**
     * @param  Collection<int, FlightFinancialEntry>  $entries
     * @return Collection<int, FlightFinancialEntry>
     */
    private function entriesForOperationalDay(Collection $entries, CarbonImmutable $day): Collection
    {
        return $entries->filter(function (FlightFinancialEntry $entry) use ($day): bool {
            $flight = $entry->flight;
            $operationalAt = $flight?->actual_departure_at
                ?? $flight?->operationally_closed_at
                ?? $flight?->administratively_closed_at
                ?? $flight?->scheduled_departure_at;

            return $operationalAt?->timezone(config('app.timezone'))->isSameDay($day) ?? false;
        });
    }

    /**
     * @param  Collection<int, FlightFinancialEntry>  $entries
     */
    private function sumCategory(Collection $entries, FinancialCategory $category): int
    {
        return $entries
            ->where('category', $category)
            ->sum(fn (FlightFinancialEntry $entry): int => $this->money->centsFromDecimal((string) $entry->amount));
    }

    /**
     * @param  Collection<int, FlightFinancialEntry>  $entries
     */
    public function sumFuelCosts(Collection $entries): int
    {
        return $entries
            ->where('category', FinancialCategory::DirectCost)
            ->where('source', FinancialEntrySource::FuelConsumption)
            ->sum(fn (FlightFinancialEntry $entry): int => $this->money->centsFromDecimal((string) $entry->amount));
    }
}
