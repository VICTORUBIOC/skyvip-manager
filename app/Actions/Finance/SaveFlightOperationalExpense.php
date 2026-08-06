<?php

namespace App\Actions\Finance;

use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use App\Models\FlightOperationalExpense;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class SaveFlightOperationalExpense
{
    public function handle(User $actor, Flight $flight, array $data, ?UploadedFile $receipt = null, ?FlightOperationalExpense $expense = null): FlightOperationalExpense
    {
        Gate::forUser($actor)->authorize('update', $flight);
        if (in_array($flight->status, [FlightStatus::OperationallyClosed, FlightStatus::Closed], true)) {
            throw new InvalidArgumentException('No se pueden modificar gastos de un vuelo cerrado.');
        }
        if (($data['category'] ?? '') === 'refill') {
            throw new InvalidArgumentException('Registre los refills en el módulo de combustible para evitar duplicar costos.');
        }
        if (! ($data['is_billable'] ?? false) && ! ($data['is_internal_cost'] ?? false)) {
            throw new InvalidArgumentException('El gasto debe ser cobrable, costo interno o ambas opciones.');
        }
        $total = $this->total((string) $data['quantity'], (string) $data['unit_amount']);
        $receiptPath = $receipt?->store('operational-expenses', 'local') ?? $expense?->receipt_path;

        return DB::transaction(function () use ($actor, $flight, $data, $expense, $total, $receiptPath): FlightOperationalExpense {
            $attributes = [
                'flight_id' => $flight->id, 'airport_id' => $data['airport_id'] ?? null, 'category' => $data['category'], 'description' => $data['description'], 'expense_date' => $data['expense_date'],
                'quantity' => $data['quantity'], 'unit_amount' => $data['unit_amount'], 'total_amount' => $total,
                'is_billable' => (bool) $data['is_billable'], 'is_internal_cost' => (bool) $data['is_internal_cost'], 'is_included' => (bool) ($data['is_included'] ?? false), 'is_taxable' => (bool) ($data['is_taxable'] ?? false),
                'receipt_path' => $receiptPath, 'reference_number' => $data['reference_number'] ?? null, 'notes' => $data['notes'] ?? null,
                'snapshot' => ['quantity' => (string) $data['quantity'], 'unit_amount' => (string) $data['unit_amount'], 'total_amount' => $total, 'is_included' => (bool) ($data['is_included'] ?? false)],
            ];
            if ($expense instanceof FlightOperationalExpense) { $expense->forceFill($attributes)->save(); return $expense->refresh(); }
            return FlightOperationalExpense::query()->create($attributes + ['created_by_user_id' => $actor->id])->refresh();
        });
    }

    private function total(string $quantity, string $unitAmount): string
    {
        if (preg_match('/^\d{1,8}(\.\d{1,2})?$/', $quantity) !== 1 || preg_match('/^\d{1,8}(\.\d{1,4})?$/', $unitAmount) !== 1) { throw new InvalidArgumentException('Cantidad y valor unitario deben ser decimales válidos.'); }
        [$q, $qf] = array_pad(explode('.', $quantity, 2), 2, ''); [$u, $uf] = array_pad(explode('.', $unitAmount, 2), 2, '');
        $quantityUnits = ((int) $q * 100) + (int) str_pad($qf, 2, '0'); $unitUnits = ((int) $u * 10000) + (int) str_pad($uf, 4, '0');
        $cents = intdiv(($quantityUnits * $unitUnits) + 5000, 10000);
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
