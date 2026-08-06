<?php

namespace App\Actions\Finance;

use App\Enums\Finance\FinancialCategory;
use App\Enums\Finance\FinancialEntrySource;
use App\Models\Flight;
use App\Models\FlightFinancialEntry;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CalculateDirectFlightMargin
{
    /**
     * @return Collection<int, FlightFinancialEntry>
     */
    public function handle(Flight $flight): Collection
    {
        $flight->loadMissing(['quote']);

        $this->assertCurrency($this->currency());

        return DB::transaction(function () use ($flight): Collection {
            $revenueCents = $this->revenueCents($flight);

            if ($revenueCents === null) {
                return new Collection;
            }

            $revenue = $this->upsertEntry(
                $flight,
                FinancialCategory::Revenue,
                FinancialEntrySource::RevenueSnapshot,
                'Ingreso desde cotizacion',
                $this->formatCents($revenueCents),
                [
                    'provisional' => true,
                    'quote_id' => $flight->quote_id,
                    'source_field' => 'quotes.total_amount',
                ],
            );

            $directCostCents = $this->directCostCents($flight);
            $marginCents = $revenueCents - $directCostCents;

            $margin = $this->upsertEntry(
                $flight,
                FinancialCategory::DirectMargin,
                FinancialEntrySource::DirectMargin,
                'Margen directo provisional',
                $this->formatCents($marginCents),
                [
                    'provisional' => true,
                    'formula' => 'revenue_minus_direct_costs',
                    'revenue_amount' => $this->formatCents($revenueCents),
                    'direct_cost_amount' => $this->formatCents($directCostCents),
                ],
            );

            return new Collection([$revenue, $margin]);
        });
    }

    private function revenueCents(Flight $flight): ?int
    {
        if ($flight->quote?->total_amount === null) {
            return null;
        }

        return DecimalQuantity::fromString((string) $flight->quote->total_amount, 'Quote total amount')->minorUnits;
    }

    private function directCostCents(Flight $flight): int
    {
        return FlightFinancialEntry::query()
            ->where('flight_id', $flight->id)
            ->where('category', FinancialCategory::DirectCost->value)
            ->where('source', '!=', FinancialEntrySource::FuelConsumption->value)
            ->get()
            ->sum(fn (FlightFinancialEntry $entry): int => DecimalQuantity::fromString((string) $entry->amount, 'Direct cost amount')->minorUnits);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function upsertEntry(
        Flight $flight,
        FinancialCategory $category,
        FinancialEntrySource $source,
        string $description,
        string $amount,
        array $snapshot,
    ): FlightFinancialEntry {
        return FlightFinancialEntry::query()
            ->updateOrCreate(
                [
                    'flight_id' => $flight->id,
                    'category' => $category->value,
                    'source' => $source->value,
                ],
                [
                    'description' => $description,
                    'amount' => $amount,
                    'currency' => $this->currency(),
                    'snapshot' => array_merge($snapshot, [
                        'category' => $category->value,
                        'source' => $source->value,
                        'currency' => $this->currency(),
                    ]),
                ],
            )
            ->refresh()
            ->load(['flight']);
    }

    private function formatCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    private function currency(): string
    {
        return (string) config('skyvip.finance.currency', 'USD');
    }

    private function assertCurrency(string $currency): void
    {
        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new InvalidArgumentException('Finance currency must be a three-letter ISO code.');
        }
    }
}
