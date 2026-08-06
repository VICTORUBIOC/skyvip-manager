<?php

namespace App\Actions\Fuel;

use App\Models\FuelAdvance;
use App\Models\FuelTankerLoad;
use App\Models\User;
use App\Services\Fuel\FuelAdvanceBalanceService;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class RegisterFuelTankerLoad
{
    public function __construct(private readonly FuelAdvanceBalanceService $balances) {}

    public function handle(User $actor, array $data, ?UploadedFile $receipt = null): FuelTankerLoad
    {
        Gate::forUser($actor)->authorize('create', FuelTankerLoad::class);
        $gallons = DecimalQuantity::fromString((string) $data['gallons'], 'Galones de carga');
        $amount = DecimalQuantity::fromString((string) $data['total_amount'], 'Valor de carga');
        if ($gallons->minorUnits <= 0 || $amount->minorUnits <= 0 || preg_match('/^\d{1,8}(\.\d{1,4})?$/', (string) $data['unit_cost']) !== 1) { throw new InvalidArgumentException('La carga requiere galones, valor y costo unitario válidos.'); }
        $receiptPath = $receipt?->store('fuel-tanker-loads', 'local');
        return DB::transaction(function () use ($data, $gallons, $amount, $receiptPath, $actor): FuelTankerLoad {
            $advance = isset($data['fuel_advance_id']) ? FuelAdvance::query()->lockForUpdate()->find($data['fuel_advance_id']) : null;
            if ($advance !== null) {
                $balance = $this->balances->balance($advance);
                if ($advance->fuel_location_id !== (int) $data['fuel_location_id'] || $amount->minorUnits > $balance['usd_cents'] || $gallons->minorUnits > $balance['gallon_hundredths']) { throw new InvalidArgumentException('La carga excede el saldo conciliable del anticipo seleccionado.'); }
            }
            return FuelTankerLoad::query()->create([
            'fuel_location_id' => $data['fuel_location_id'], 'fuel_advance_id' => $advance?->id, 'supplier' => $data['supplier'], 'received_on' => $data['received_on'], 'load_number' => $data['load_number'],
            'gallons' => $gallons->value, 'total_amount' => $amount->value, 'unit_cost' => $data['unit_cost'], 'reference_number' => $data['reference_number'] ?? null, 'receipt_path' => $receiptPath, 'notes' => $data['notes'] ?? null, 'created_by_user_id' => $actor->id,
            ])->refresh();
        });
    }
}
