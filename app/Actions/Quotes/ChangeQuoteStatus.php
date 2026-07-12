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
        Gate::forUser($actor)->authorize('changeStatus', $quote);

        if ($quote->status === $toStatus) {
            return $quote->refresh()->load(['statusHistory']);
        }

        $this->assertAllowedTransition($quote->status, $toStatus);
        $this->assertRequiredNotes($toStatus, $notes);

        return DB::transaction(function () use ($actor, $quote, $toStatus, $notes): Quote {
            $fromStatus = $quote->status;

            $quote->forceFill([
                'status' => $toStatus,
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
            QuoteStatus::Draft => [QuoteStatus::Sent, QuoteStatus::Dismissed],
            QuoteStatus::Sent => [QuoteStatus::Dismissed],
            QuoteStatus::Dismissed, QuoteStatus::Converted => [],
        };

        if (! in_array($toStatus, $allowed, true)) {
            throw new InvalidArgumentException("Quote transition [{$fromStatus->value} -> {$toStatus->value}] is not allowed.");
        }
    }

    private function assertRequiredNotes(QuoteStatus $toStatus, ?string $notes): void
    {
        if ($toStatus !== QuoteStatus::Dismissed) {
            return;
        }

        if (trim((string) $notes) === '') {
            throw new InvalidArgumentException('Dismissed quotes require a reason.');
        }
    }
}
