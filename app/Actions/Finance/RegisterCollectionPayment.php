<?php

namespace App\Actions\Finance;

use App\Models\CollectionPayment;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\Quote;
use App\Models\User;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class RegisterCollectionPayment
{
    public function handle(User $actor, array $data, ?UploadedFile $receipt = null): CollectionPayment
    {
        Gate::forUser($actor)->authorize('create', CollectionPayment::class);
        $amount = DecimalQuantity::fromString((string) $data['amount'], 'Valor del cobro');
        if ($amount->minorUnits === 0) { throw new InvalidArgumentException('El valor del cobro debe ser mayor que cero.'); }
        $path = $receipt?->store('collection-payments', 'local');
        return DB::transaction(function () use ($data, $amount, $path, $actor): CollectionPayment {
            $customer = Customer::query()->findOrFail($data['customer_id']);
            $quote = isset($data['quote_id']) ? Quote::query()->lockForUpdate()->find($data['quote_id']) : null;
            $flight = isset($data['flight_id']) ? Flight::query()->lockForUpdate()->find($data['flight_id']) : null;
            if (($quote !== null && $quote->customer_id !== $customer->id) || ($flight !== null && $flight->customer_id !== $customer->id)) { throw new InvalidArgumentException('El cliente no corresponde al documento seleccionado.'); }
            $this->assertNotOverpaid($quote, $flight, $amount->minorUnits);
            return CollectionPayment::query()->create([
            'customer_id' => $customer->id, 'quote_id' => $quote?->id, 'flight_id' => $flight?->id, 'paid_on' => $data['paid_on'], 'amount' => $amount->value,
            'payment_method' => $data['payment_method'], 'reference_number' => $data['reference_number'] ?? null, 'receipt_path' => $path, 'notes' => $data['notes'] ?? null, 'created_by_user_id' => $actor->id,
            ])->refresh();
        });
    }

    private function assertNotOverpaid(?Quote $quote, ?Flight $flight, int $newAmount): void
    {
        $document = $quote ?? $flight?->quote;
        if ($document === null) { return; }
        $alreadyPaid = CollectionPayment::query()->where('status', 'valid')->where(function ($query) use ($quote, $flight, $document): void {
            $query->when($quote !== null, fn ($nested) => $nested->where('quote_id', $quote->id))
                ->when($quote === null && $flight !== null, fn ($nested) => $nested->where('flight_id', $flight->id));
        })->get()->sum(fn (CollectionPayment $payment): int => DecimalQuantity::fromString((string) $payment->amount, 'Cobro')->minorUnits);
        $total = DecimalQuantity::fromString((string) $document->total_amount, 'Total del documento')->minorUnits;
        if ($alreadyPaid + $newAmount > $total) { throw new InvalidArgumentException('El cobro supera el saldo pendiente del documento.'); }
    }
}
