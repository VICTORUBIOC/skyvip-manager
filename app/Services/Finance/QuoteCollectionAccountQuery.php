<?php

namespace App\Services\Finance;

use App\Enums\Quotes\QuoteStatus;
use App\Models\CollectionPayment;
use App\Models\Flight;
use App\Models\Quote;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

final class QuoteCollectionAccountQuery
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Quote>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)
            ->orderByRaw('case when quotes.total_amount > coalesce(payment_totals.paid_amount, 0) then 0 else 1 end')
            ->orderByRaw('case when first_flight_at is null then 1 else 0 end')
            ->orderBy('first_flight_at')
            ->orderBy('quotes.created_at')
            ->paginate(20);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total_cents: int, paid_cents: int, balance_cents: int, debt_count: int, paid_count: int}
     */
    public function summary(array $filters): array
    {
        $totals = $this->filteredQuery($filters)
            ->select([])
            ->selectRaw('coalesce(sum(quotes.total_amount), 0) as total_amount')
            ->selectRaw('coalesce(sum(coalesce(payment_totals.paid_amount, 0)), 0) as paid_amount')
            ->selectRaw('sum(case when quotes.total_amount > coalesce(payment_totals.paid_amount, 0) and coalesce(payment_totals.paid_amount, 0) = 0 then 1 else 0 end) as debt_count')
            ->selectRaw('sum(case when quotes.total_amount <= coalesce(payment_totals.paid_amount, 0) and coalesce(payment_totals.paid_amount, 0) > 0 then 1 else 0 end) as paid_count')
            ->first();

        $total = $this->cents((string) ($totals?->total_amount ?? '0'));
        $paid = $this->cents((string) ($totals?->paid_amount ?? '0'));

        return [
            'total_cents' => $total,
            'paid_cents' => $paid,
            'balance_cents' => max(0, $total - $paid),
            'debt_count' => (int) ($totals?->debt_count ?? 0),
            'paid_count' => (int) ($totals?->paid_count ?? 0),
        ];
    }

    /**
     * @return array{total: string, paid: string, balance: string, balance_cents: int, state: string, state_tone: string}
     */
    public function accountValues(Quote $quote): array
    {
        $total = $this->cents((string) $quote->total_amount);
        $paid = $this->cents((string) ($quote->valid_paid_amount ?? '0'));
        $balance = $total - $paid;

        [$state, $tone] = match (true) {
            $paid === 0 && $balance > 0 => ['Pendiente', 'warning'],
            $balance > 0 => ['Pago parcial', 'primary'],
            $balance === 0 && $paid > 0 => ['Pagado', 'success'],
            default => ['Sobrepagado', 'danger'],
        };

        return [
            'total' => $this->money($total),
            'paid' => $this->money($paid),
            'balance' => $this->money(max(0, $balance)),
            'balance_cents' => max(0, $balance),
            'state' => $state,
            'state_tone' => $tone,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        $paymentTotals = CollectionPayment::query()
            ->valid()
            ->selectRaw('quote_id, sum(amount) as paid_amount')
            ->whereNotNull('quote_id')
            ->groupBy('quote_id');

        $query = Quote::query()
            ->select('quotes.*')
            ->selectRaw('coalesce(payment_totals.paid_amount, 0) as valid_paid_amount')
            ->leftJoinSub($paymentTotals, 'payment_totals', fn ($join) => $join->on('payment_totals.quote_id', '=', 'quotes.id'))
            ->with(['customer', 'route.originAirport', 'route.destinationAirport', 'flightType'])
            ->withCount('flights')
            ->addSelect([
                'first_flight_at' => Flight::query()
                    ->select('scheduled_departure_at')
                    ->whereColumn('quote_id', 'quotes.id')
                    ->orderBy('scheduled_departure_at')
                    ->limit(1),
                'last_payment_on' => CollectionPayment::query()
                    ->valid()
                    ->select('paid_on')
                    ->whereColumn('quote_id', 'quotes.id')
                    ->orderByDesc('paid_on')
                    ->orderByDesc('id')
                    ->limit(1),
                'last_payment_method' => CollectionPayment::query()
                    ->valid()
                    ->select('payment_method')
                    ->whereColumn('quote_id', 'quotes.id')
                    ->orderByDesc('paid_on')
                    ->orderByDesc('id')
                    ->limit(1),
            ])
            ->where('quotes.status', QuoteStatus::Converted->value);

        $this->applyFilters($query, $filters);

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $query
            ->when($filters['customer_id'] ?? null, fn (Builder $query, int $customerId) => $query->where('quotes.customer_id', $customerId))
            ->when($filters['service_id'] ?? null, fn (Builder $query, int $serviceId) => $query->where('quotes.flight_type_id', $serviceId))
            ->when($filters['quoted_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('quotes.created_at', '>=', $date))
            ->when($filters['quoted_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('quotes.created_at', '<=', $date))
            ->when($filters['flight_from'] ?? null, fn (Builder $query, string $date) => $query->whereHas('flights', fn (Builder $flights) => $flights->whereDate('scheduled_departure_at', '>=', $date)))
            ->when($filters['flight_to'] ?? null, fn (Builder $query, string $date) => $query->whereHas('flights', fn (Builder $flights) => $flights->whereDate('scheduled_departure_at', '<=', $date)))
            ->when($filters['last_payment_method'] ?? null, function (Builder $query, string $method): void {
                $query->where(CollectionPayment::query()
                    ->valid()
                    ->select('payment_method')
                    ->whereColumn('quote_id', 'quotes.id')
                    ->orderByDesc('paid_on')
                    ->orderByDesc('id')
                    ->limit(1), '=', $method);
            });

        if (filled($filters['search'] ?? null)) {
            $term = '%'.trim((string) $filters['search']).'%';

            $query->where(function (Builder $search) use ($term): void {
                $search->where('quotes.id', 'like', $term)
                    ->orWhereHas('customer', function (Builder $customer) use ($term): void {
                        $customer->where('name', 'like', $term)
                            ->orWhere('legal_name', 'like', $term)
                            ->orWhere('trade_name', 'like', $term)
                            ->orWhere('identification_number', 'like', $term)
                            ->orWhere('document_reference', 'like', $term);
                    })
                    ->orWhereHas('route', fn (Builder $route) => $route->where('name', 'like', $term))
                    ->orWhereHas('collectionPayments', fn (Builder $payment) => $payment->valid()->where('reference_number', 'like', $term));
            });
        }

        match ($filters['account_state'] ?? 'balance') {
            'debt' => $query->whereRaw('quotes.total_amount > coalesce(payment_totals.paid_amount, 0)')->whereRaw('coalesce(payment_totals.paid_amount, 0) = 0'),
            'paid' => $query->whereRaw('quotes.total_amount <= coalesce(payment_totals.paid_amount, 0)')->whereRaw('coalesce(payment_totals.paid_amount, 0) > 0'),
            'all' => null,
            default => $query->whereRaw('quotes.total_amount > coalesce(payment_totals.paid_amount, 0)'),
        };
    }

    private function cents(string $value): int
    {
        return DecimalQuantity::fromString($value, 'Monto de cartera')->minorUnits;
    }

    private function money(int $cents): string
    {
        return '$'.intdiv($cents, 100).','.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
