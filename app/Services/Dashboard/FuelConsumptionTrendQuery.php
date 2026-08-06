<?php

namespace App\Services\Dashboard;

use App\Services\Finance\OperationalCostPeriodQuery;
use App\ValueObjects\DashboardPeriod;
use Illuminate\Support\Collection;

final readonly class FuelConsumptionTrendQuery
{
    public function __construct(private OperationalCostPeriodQuery $operationalCosts) {}

    /**
     * @return array{items: array<int, array{label: string, gallons: string, x: int, y: int}>, line_points: string, total_gallons: string}
     */
    public function get(DashboardPeriod $period): array
    {
        $records = $this->operationalCosts->get($period)
            ->filter(fn (array $record): bool => $record['fuel_hundredths'] > 0);

        $items = $period->mode === 'day'
            ? $records->values()
            : $this->groupByDay($records);

        return $this->chart($items);
    }

    /**
     * @param  Collection<int, array{flight_id: int, operational_date: string, label: string, cost_cents: int, additional_fuel_cents: int, fuel_hundredths: int}>  $records
     * @return Collection<int, array{label: string, fuel_hundredths: int}>
     */
    private function groupByDay(Collection $records): Collection
    {
        return $records
            ->groupBy('operational_date')
            ->map(fn (Collection $day, string $date): array => [
                'label' => $date,
                'fuel_hundredths' => $day->sum('fuel_hundredths'),
            ])
            ->values();
    }

    /**
     * @param  Collection<int, array{label: string, fuel_hundredths: int}>  $items
     * @return array{items: array<int, array{label: string, gallons: string, x: int, y: int}>, line_points: string, total_gallons: string}
     */
    private function chart(Collection $items): array
    {
        if ($items->isEmpty()) {
            return ['items' => [], 'line_points' => '', 'total_gallons' => '0.00'];
        }

        $maximum = max(1, ...$items->pluck('fuel_hundredths')->all());
        $count = $items->count();
        $points = $items->values()->map(function (array $item, int $index) use ($count, $maximum): array {
            $x = $count === 1 ? 500 : intdiv($index * 1000, $count - 1);
            $y = 250 - intdiv($item['fuel_hundredths'] * 220, $maximum);

            return [
                'label' => $item['label'],
                'gallons' => $this->formatGallons($item['fuel_hundredths']),
                'x' => $x,
                'y' => $y,
            ];
        });

        return [
            'items' => $points->all(),
            'line_points' => $points->map(fn (array $point): string => $point['x'].','.$point['y'])->implode(' '),
            'total_gallons' => $this->formatGallons($items->sum('fuel_hundredths')),
        ];
    }

    private function formatGallons(int $hundredths): string
    {
        return intdiv($hundredths, 100).'.'.str_pad((string) ($hundredths % 100), 2, '0', STR_PAD_LEFT);
    }
}
