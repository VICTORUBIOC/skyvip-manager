<?php

namespace App\Actions\Quotes;

use App\Enums\Quotes\QuoteStatus;
use App\Models\Quote;
use App\Models\User;

class ApproveQuote
{
    public function __construct(private readonly ChangeQuoteStatus $changeQuoteStatus) {}

    public function handle(User $actor, Quote $quote, ?string $notes = null): Quote
    {
        return $this->changeQuoteStatus->handle(
            actor: $actor,
            quote: $quote,
            toStatus: QuoteStatus::Approved,
            notes: $notes,
        );
    }
}
