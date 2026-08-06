<?php

namespace App\Services\Dashboard;

use App\Models\CollectionPayment;
use App\Services\Finance\OperationalCostPeriodQuery;
use App\ValueObjects\DashboardPeriod;
use Carbon\CarbonImmutable;

final readonly class RevenueCostTrendQuery
{
    public function __construct(
        private DashboardMoney $money,
        private OperationalCostPeriodQuery $operationalCosts,
    ) {}

    /**
     * @return array{range: int, days: array<int, array<string, int|string>>, max_cents: int}
     */
    public function get(?DashboardPeriod $period = null): array
    {
        $period ??= DashboardPeriod::fromInput('week', DashboardPeriod::defaultInputFor('week'));
        $range = $period->days();
        $start = $period->startsAt;
        $end = $period->endsAt;

        $costRecords = $this->operationalCosts->get($period);
        $collections = CollectionPayment::query()
            ->where('status', 'valid')
            ->whereNull('voided_at')
            ->whereBetween('paid_on', [$start->toDateString(), $end->toDateString()])
            ->get();

        $daysData = collect(range(0, $range - 1))
            ->map(fn (int $offset): CarbonImmutable => $start->addDays($offset))
            ->map(function (CarbonImmutable $day) use ($costRecords, $collections): array {
                $revenue = $collections->filter(fn (CollectionPayment $payment): bool => $payment->paid_on?->toDateString() === $day->toDateString())
                    ->sum(fn (CollectionPayment $payment): int => $this->money->centsFromDecimal((string) $payment->amount));
                $costs = $costRecords->where('operational_date', $day->toDateString())->sum('cost_cents');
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

}
