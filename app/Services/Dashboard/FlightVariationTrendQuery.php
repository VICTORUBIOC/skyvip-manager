<?php

namespace App\Services\Dashboard;

use App\Services\Finance\OperationalCostPeriodQuery;
use App\ValueObjects\DashboardPeriod;

final readonly class FlightVariationTrendQuery
{
    public function __construct(private OperationalCostPeriodQuery $operationalCosts) {}

    /**
     * @return array{items: array<int, array{flight_id: int, label: string, variation: string, status: string, tone: string, x: int, y: int, detail: array<string, string>}>, line_points: string, maximum: string}
     */
    public function get(DashboardPeriod $period, ?int $aircraftId = null): array
    {
        $records = $this->operationalCosts->get($period)
            ->when($aircraftId !== null, fn ($records) => $records->where('aircraft_id', $aircraftId))
            ->values();

        if ($records->isEmpty()) {
            return ['items' => [], 'line_points' => '', 'maximum' => 'USD 0.00'];
        }

        $maximum = max(1, ...$records->map(fn (array $record): int => abs($record['variation_cents']))->all());
        $count = $records->count();
        $items = $records->map(function (array $record, int $index) use ($count, $maximum): array {
            $variation = $record['variation_cents'];
            $withinMargin = $record['variation_within_margin'];
            $x = $count === 1 ? 500 : intdiv($index * 1000, $count - 1);
            $y = 140 - intdiv($variation * 100, $maximum);

            return [
                'flight_id' => $record['flight_id'],
                'label' => $record['label'],
                'variation' => $this->formatMoney($variation),
                'status' => $withinMargin ? 'Dentro del margen' : ($variation > 0 ? 'Sobre estimado' : ($variation < 0 ? 'Bajo estimado' : 'Sin variación')),
                'tone' => $withinMargin ? 'success' : ($variation > 0 ? 'danger' : ($variation < 0 ? 'success' : 'neutral')),
                'x' => $x,
                'y' => $y,
                'detail' => [
                    'date' => $record['flight_date'],
                    'time' => $record['flight_time'],
                    'pilot' => $record['pilot'],
                    'route' => $record['route'],
                    'departure_time' => $record['departure_time'],
                    'arrival_time' => $record['arrival_time'],
                    'estimated_cost' => $this->formatAbsoluteMoney($record['estimated_cost_cents']),
                    'real_cost' => $this->formatAbsoluteMoney($record['cost_cents']),
                    'variation' => $this->formatMoney($variation),
                ],
            ];
        });

        return [
            'items' => $items->all(),
            'line_points' => $items->map(fn (array $item): string => $item['x'].','.$item['y'])->implode(' '),
            'maximum' => $this->formatAbsoluteMoney($maximum),
        ];
    }

    private function formatMoney(int $cents): string
    {
        $sign = $cents > 0 ? '+' : ($cents < 0 ? '-' : '');
        $absolute = abs($cents);

        return $sign.'USD '.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    private function formatAbsoluteMoney(int $cents): string
    {
        return 'USD '.intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
