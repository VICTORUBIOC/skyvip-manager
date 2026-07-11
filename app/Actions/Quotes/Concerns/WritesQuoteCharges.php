<?php

namespace App\Actions\Quotes\Concerns;

use App\Models\Quote;
use App\ValueObjects\Pricing\QuotePrice;

trait WritesQuoteCharges
{
    private function replaceQuoteCharges(Quote $quote, QuotePrice $price): void
    {
        $quote->charges()->delete();
        $this->createQuoteCharges($quote, $price);
    }

    private function createQuoteCharges(Quote $quote, QuotePrice $price): void
    {
        foreach ($price->charges as $index => $charge) {
            $quote->charges()->create([
                'code' => $charge['code'],
                'name' => $charge['name'],
                'category' => $charge['category'],
                'amount' => $charge['amount'],
                'snapshot' => $charge['snapshot'],
                'sort_order' => $index + 1,
            ]);
        }
    }
}
