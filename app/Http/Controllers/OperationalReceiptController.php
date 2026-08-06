<?php

namespace App\Http\Controllers;

use App\Enums\Access\PermissionName;
use App\Models\CollectionPayment;
use App\Models\FlightOperationalExpense;
use App\Models\FuelAdvance;
use App\Models\FuelTankerLoad;
use Illuminate\Support\Facades\Storage;

class OperationalReceiptController
{
    public function show(string $type, int $record)
    {
        $model = match ($type) {
            'expense' => FlightOperationalExpense::query()->findOrFail($record),
            'collection' => CollectionPayment::query()->findOrFail($record),
            'advance' => FuelAdvance::query()->findOrFail($record),
            'load' => FuelTankerLoad::query()->findOrFail($record),
            default => abort(404),
        };
        abort_unless($model->receipt_path !== null && Storage::disk('local')->exists($model->receipt_path), 404);
        $user = request()->user();
        $allowed = match ($type) {
            'expense' => $user?->can(PermissionName::ViewInternalCosts->value) && $user?->can('view', $model->flight),
            'collection' => $user?->can('view', $model),
            default => $user?->can('view', $model),
        };
        abort_unless($allowed, 403);

        return Storage::disk('local')->response($model->receipt_path, basename($model->receipt_path));
    }
}
