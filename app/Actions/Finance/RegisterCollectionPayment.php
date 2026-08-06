<?php

namespace App\Actions\Finance;

use App\Models\CollectionPayment;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\User;
use App\Enums\Quotes\QuoteStatus;
use App\Services\Finance\QuoteCollectionBalance;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class RegisterCollectionPayment
{
    public function __construct(private readonly QuoteCollectionBalance $balances) {}

    public function handle(User $actor, array $data, ?UploadedFile $receipt = null): CollectionPayment
    {
        Gate::forUser($actor)->authorize('create', CollectionPayment::class);
        $amount = DecimalQuantity::fromString((string) $data['amount'], 'Valor del cobro');
        if ($amount->minorUnits === 0) { throw new InvalidArgumentException('El valor del cobro debe ser mayor que cero.'); }
        $path = $receipt?->store('collection-payments', 'local');
        return DB::transaction(function () use ($data, $amount, $path, $actor): CollectionPayment {
            $customer = Customer::query()->findOrFail($data['customer_id']);
            $quote = Quote::query()->lockForUpdate()->findOrFail($data['quote_id']);

            if (! $customer->is_active) {
                throw new InvalidArgumentException('El cliente seleccionado no se encuentra activo.');
            }

            if ($quote->customer_id !== $customer->id) {
                throw new InvalidArgumentException('La cotización no corresponde al cliente seleccionado.');
            }

            if ($quote->status !== QuoteStatus::Converted) {
                throw new InvalidArgumentException('Solo se pueden registrar cobros para cotizaciones convertidas.');
            }

            $balance = $this->balances->summary($quote, lockPayments: true);

            if ($amount->minorUnits > $balance['balance_cents']) {
                throw new InvalidArgumentException('El cobro supera el saldo pendiente de la cotización.');
            }

            return CollectionPayment::query()->create([
            'customer_id' => $customer->id, 'quote_id' => $quote->id, 'flight_id' => null, 'paid_on' => $data['paid_on'], 'amount' => $amount->value,
            'payment_method' => $data['payment_method'], 'reference_number' => $data['reference_number'] ?? null, 'receipt_path' => $path, 'notes' => $data['notes'] ?? null, 'created_by_user_id' => $actor->id,
            ])->refresh();
        });
    }

}
