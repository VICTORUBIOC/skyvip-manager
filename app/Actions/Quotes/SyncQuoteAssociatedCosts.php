<?php

namespace App\Actions\Quotes;

use App\Models\Quote;
use App\Models\QuoteCostConcept;
use App\ValueObjects\Pricing\QuotePrice;
use App\ValueObjects\Quotes\QuoteAssociatedCostData;
use InvalidArgumentException;

class SyncQuoteAssociatedCosts
{
    /**
     * @param  list<QuoteAssociatedCostData>  $data
     */
    public function handle(Quote $quote, array $data, QuotePrice $price): void
    {
        $concepts = QuoteCostConcept::query()
            ->whereIn('id', array_map(fn (QuoteAssociatedCostData $cost): int => $cost->conceptId, $data))
            ->get()
            ->keyBy('id');

        if (collect($data)->contains(
            fn (QuoteAssociatedCostData $cost): bool => ! $concepts->has($cost->conceptId),
        )) {
            throw new InvalidArgumentException('Uno de los conceptos asociados ya no está disponible.');
        }

        $quote->associatedCosts()->delete();

        foreach ($data as $index => $cost) {
            /** @var QuoteCostConcept $concept */
            $concept = $concepts->get($cost->conceptId);
            $priced = $price->associatedCosts[$index];

            $quote->associatedCosts()->create([
                'quote_cost_concept_id' => $concept->id,
                'code' => $concept->code,
                'name' => $concept->name,
                'category' => $concept->category,
                'description' => $cost->description,
                'quantity' => $priced['quantity'],
                'unit_amount' => $priced['unit_amount'],
                'total_amount' => $priced['total_amount'],
                'is_billable' => $cost->isBillable,
                'is_internal_cost' => $cost->isInternalCost,
                'is_taxable' => $cost->isTaxable,
                'notes' => $cost->notes,
                'snapshot' => [
                    'concept_id' => $concept->id,
                    'code' => $concept->code,
                    'name' => $concept->name,
                    'category' => $concept->category,
                    'is_billable' => $cost->isBillable,
                    'is_internal_cost' => $cost->isInternalCost,
                    'is_taxable' => $cost->isTaxable,
                    'quantity' => $priced['quantity'],
                    'unit_amount' => $priced['unit_amount'],
                    'total_amount' => $priced['total_amount'],
                ],
                'sort_order' => $cost->sortOrder ?? ($index + 1),
            ]);
        }
    }
}
