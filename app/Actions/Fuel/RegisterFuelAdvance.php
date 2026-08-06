<?php

namespace App\Actions\Fuel;

use App\Models\FuelAdvance;
use App\Models\User;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class RegisterFuelAdvance
{
    public function handle(User $actor, array $data, ?UploadedFile $receipt = null): FuelAdvance
    {
        Gate::forUser($actor)->authorize('create', FuelAdvance::class);
        $amount = DecimalQuantity::fromString((string) $data['amount_paid'], 'Valor del anticipo');
        $gallons = DecimalQuantity::fromString((string) $data['credited_gallons'], 'Galones acreditados');
        if ($amount->minorUnits <= 0 || $gallons->minorUnits <= 0 || preg_match('/^\d{1,8}(\.\d{1,4})?$/', (string) $data['unit_cost']) !== 1) { throw new InvalidArgumentException('El anticipo requiere valores positivos y un costo por galón válido.'); }
        $receiptPath = $receipt?->store('fuel-advances', 'local');
        return DB::transaction(fn (): FuelAdvance => FuelAdvance::query()->create([
            'fuel_location_id' => $data['fuel_location_id'], 'supplier' => $data['supplier'], 'paid_on' => $data['paid_on'], 'amount_paid' => $amount->value, 'credited_gallons' => $gallons->value,
            'unit_cost' => $data['unit_cost'], 'reference_number' => $data['reference_number'] ?? null, 'receipt_path' => $receiptPath, 'notes' => $data['notes'] ?? null, 'created_by_user_id' => $actor->id,
        ])->refresh());
    }
}
