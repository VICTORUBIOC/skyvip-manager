<?php

namespace App\Services\Finance;

use App\Models\CollectionPayment;
use App\Models\Quote;
use App\ValueObjects\DecimalQuantity;

final class QuoteCollectionBalance
{
    /**
     * @return array{total_cents: int, paid_cents: int, balance_cents: int}
     */
    public function summary(Quote $quote, bool $lockPayments = false): array
    {
        $total = DecimalQuantity::fromString((string) $quote->total_amount, 'Total de la cotización')->minorUnits;
        $payments = CollectionPayment::query()
            ->where('quote_id', $quote->id)
            ->valid()
            ->when($lockPayments, fn ($query) => $query->lockForUpdate())
            ->get();
        $paid = $payments->sum(fn (CollectionPayment $payment): int => DecimalQuantity::fromString((string) $payment->amount, 'Cobro')->minorUnits);

        return [
            'total_cents' => $total,
            'paid_cents' => $paid,
            'balance_cents' => max(0, $total - $paid),
        ];
    }
}
