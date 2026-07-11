<?php

namespace App\Actions\Quotes;

use App\Enums\Quotes\QuoteStatus;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class ChangeQuoteStatus
{
    public function handle(User $actor, Quote $quote, QuoteStatus $toStatus, ?string $notes = null): Quote
    {
        $ability = $toStatus === QuoteStatus::Approved ? 'approve' : 'changeStatus';

        Gate::forUser($actor)->authorize($ability, $quote);

        if ($quote->status === $toStatus) {
            return $quote->refresh()->load(['statusHistory']);
        }

        $this->assertAllowedTransition($quote->status, $toStatus);

        return DB::transaction(function () use ($actor, $quote, $toStatus, $notes): Quote {
            $fromStatus = $quote->status;

            $quote->forceFill([
                'status' => $toStatus,
                'approved_at' => $toStatus === QuoteStatus::Approved ? now() : $quote->approved_at,
            ])->save();

            $quote->statusHistory()->create([
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'changed_by_user_id' => $actor->id,
                'notes' => $notes,
            ]);

            return $quote->refresh()->load(['statusHistory']);
        });
    }

    private function assertAllowedTransition(QuoteStatus $fromStatus, QuoteStatus $toStatus): void
    {
        $allowed = match ($fromStatus) {
            QuoteStatus::Draft => [QuoteStatus::Sent, QuoteStatus::Approved, QuoteStatus::Cancelled, QuoteStatus::Expired],
            QuoteStatus::Sent => [QuoteStatus::Approved, QuoteStatus::Rejected, QuoteStatus::Cancelled, QuoteStatus::Expired],
            QuoteStatus::Approved => [QuoteStatus::Converted, QuoteStatus::Cancelled],
            QuoteStatus::Rejected, QuoteStatus::Cancelled, QuoteStatus::Converted, QuoteStatus::Expired => [],
        };

        if (! in_array($toStatus, $allowed, true)) {
            throw new InvalidArgumentException("Quote transition [{$fromStatus->value} -> {$toStatus->value}] is not allowed.");
        }
    }
}
