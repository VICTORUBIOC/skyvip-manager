<?php

namespace App\Services\Dashboard;

use App\Enums\Quotes\QuoteStatus;
use App\Models\CollectionPayment;
use App\Models\Quote;
use App\ValueObjects\DashboardPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final readonly class QuoteCollectionTrendQuery
{
    public function __construct(private DashboardMoney $money) {}

    /**
     * @return array{
     *     days: list<array{label: string, invoiced: string, collected: string, receivable: string, invoiced_cents: int, collected_cents: int, receivable_cents: int, invoiced_height: int, collected_height: int, receivable_height: int, invoiced_y: int, collected_y: int, receivable_y: int}>,
     *     has_data: bool,
     *     max: string,
     *     total_invoiced: string,
     *     total_collected: string,
     *     total_receivable: string,
     *     invoiced_points: string,
     *     collected_points: string,
     *     receivable_points: string
     * }
     */
    public function get(DashboardPeriod $period): array
    {
        $timezone = config('app.timezone');
        $start = $period->startsAt;
        $end = $period->endsAt;
        $dates = collect(range(0, $period->days() - 1))
            ->map(fn (int $offset): CarbonImmutable => $start->addDays($offset));

        $quotes = Quote::query()
            ->where('status', QuoteStatus::Converted->value)
            ->whereNotNull('converted_at')
            ->where('converted_at', '<=', $end->utc())
            ->get(['id', 'converted_at', 'total_amount']);

        $quoteIds = $quotes->pluck('id');
        $payments = $quoteIds->isEmpty()
            ? new Collection
            : CollectionPayment::query()
                ->valid()
                ->whereIn('quote_id', $quoteIds)
                ->whereDate('paid_on', '<=', $end->toDateString())
                ->get(['quote_id', 'paid_on', 'amount']);

        $invoicedByDate = $this->invoicedByDate($quotes, $timezone);
        $collectedByDate = $this->collectedByDate($payments);
        $days = $dates->map(function (CarbonImmutable $date) use ($invoicedByDate, $collectedByDate): array {
            $key = $date->toDateString();
            $invoiced = $invoicedByDate[$key] ?? 0;
            $collected = $collectedByDate[$key] ?? 0;
            $receivable = max(0, $invoiced - $collected);

            return [
                'label' => $date->format('d/m'),
                'invoiced_cents' => $invoiced,
                'collected_cents' => $collected,
                'receivable_cents' => $receivable,
            ];
        })->values();

        $max = max(1, ...$days->flatMap(fn (array $day): array => [
            $day['invoiced_cents'],
            $day['collected_cents'],
            $day['receivable_cents'],
        ])->all());
        $count = $days->count();
        $hasData = $days->contains(fn (array $day): bool => $day['invoiced_cents'] > 0 || $day['collected_cents'] > 0 || $day['receivable_cents'] > 0);
        $chartDays = $days->map(function (array $day, int $index) use ($count, $max): array {
            return [
                'label' => $day['label'],
                'invoiced' => $this->money->formatUsd($day['invoiced_cents']),
                'collected' => $this->money->formatUsd($day['collected_cents']),
                'receivable' => $this->money->formatUsd($day['receivable_cents']),
                'invoiced_cents' => $day['invoiced_cents'],
                'collected_cents' => $day['collected_cents'],
                'receivable_cents' => $day['receivable_cents'],
                'invoiced_height' => intdiv($day['invoiced_cents'] * 180, $max),
                'collected_height' => intdiv($day['collected_cents'] * 180, $max),
                'receivable_height' => intdiv($day['receivable_cents'] * 180, $max),
                'invoiced_y' => $this->yCoordinate($day['invoiced_cents'], $max),
                'collected_y' => $this->yCoordinate($day['collected_cents'], $max),
                'receivable_y' => $this->yCoordinate($day['receivable_cents'], $max),
                'x' => $count === 1 ? 50 : intdiv($index * 100, $count - 1),
            ];
        })->all();

        return [
            'days' => $chartDays,
            'has_data' => $hasData,
            'max' => $this->money->formatUsd($max),
            'total_invoiced' => $this->money->formatUsd($days->sum('invoiced_cents')),
            'total_collected' => $this->money->formatUsd($days->sum('collected_cents')),
            'total_receivable' => $this->money->formatUsd($days->sum('receivable_cents')),
            'invoiced_points' => $this->points($chartDays, 'invoiced_y'),
            'collected_points' => $this->points($chartDays, 'collected_y'),
            'receivable_points' => $this->points($chartDays, 'receivable_y'),
        ];
    }

    /**
     * @param  Collection<int, Quote>  $quotes
     * @return array<string, int>
     */
    private function invoicedByDate(Collection $quotes, string $timezone): array
    {
        return $quotes
            ->groupBy(fn (Quote $quote): string => CarbonImmutable::instance($quote->converted_at)->timezone($timezone)->toDateString())
            ->map(fn (Collection $quotes): int => $quotes->sum(fn (Quote $quote): int => $this->money->centsFromDecimal((string) $quote->total_amount)))
            ->all();
    }

    /**
     * @param  Collection<int, CollectionPayment>  $payments
     * @return array<string, int>
     */
    private function collectedByDate(Collection $payments): array
    {
        return $payments
            ->groupBy(fn (CollectionPayment $payment): string => $payment->paid_on->toDateString())
            ->map(fn (Collection $payments): int => $payments->sum(fn (CollectionPayment $payment): int => $this->money->centsFromDecimal((string) $payment->amount)))
            ->all();
    }

    private function yCoordinate(int $amount, int $max): int
    {
        return 96 - intdiv($amount * 92, $max);
    }

    /**
     * @param  list<array{x: int, invoiced_y: int, collected_y: int, receivable_y: int}>  $days
     */
    private function points(array $days, string $field): string
    {
        return collect($days)
            ->map(fn (array $day): string => $day['x'].','.$day[$field])
            ->implode(' ');
    }
}
