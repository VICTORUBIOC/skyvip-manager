<?php

namespace App\Actions\Finance;

use App\Models\CollectionPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class VoidCollectionPayment
{
    public function handle(User $actor, CollectionPayment $payment, string $notes): CollectionPayment
    {
        Gate::forUser($actor)->authorize('void', $payment);
        if (! $payment->isValid()) { throw new InvalidArgumentException('El cobro ya se encuentra anulado.'); }
        if (trim($notes) === '') { throw new InvalidArgumentException('Indique el motivo de la anulación.'); }
        return DB::transaction(function () use ($actor, $payment, $notes): CollectionPayment {
            $payment->forceFill(['status' => 'voided', 'voided_at' => now(), 'voided_by_user_id' => $actor->id, 'void_notes' => $notes])->save();
            return $payment->refresh();
        });
    }
}
