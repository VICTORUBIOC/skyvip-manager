<?php

namespace App\Filament\Pages;

use App\Actions\Fuel\RegisterFuelAdvance;
use App\Actions\Fuel\RegisterFuelTankerLoad;
use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\FuelAdvance;
use App\Models\FuelLocation;
use App\Models\FuelTankerLoad;
use App\Models\User;
use App\Services\Fuel\FuelAdvanceBalanceService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use UnitEnum;

class FuelAdvanceControl extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-circle-stack';
    protected static ?string $navigationLabel = 'Anticipos y cargas';
    protected static string|UnitEnum|null $navigationGroup = 'Operacion';
    protected static ?int $navigationSort = 30;
    protected string $view = 'filament.pages.fuel-advance-control';

    public ?int $advanceLocationId = null; public string $advanceSupplier = ''; public string $advancePaidOn = ''; public string $advanceAmount = '0.00'; public string $advanceGallons = '0.00'; public string $advanceUnitCost = '0.0000'; public ?string $advanceReference = null; public ?string $advanceNotes = null;
    public ?int $loadLocationId = null; public ?int $loadAdvanceId = null; public string $loadSupplier = ''; public string $loadReceivedOn = ''; public string $loadNumber = ''; public string $loadGallons = '0.00'; public string $loadAmount = '0.00'; public string $loadUnitCost = '0.0000'; public ?string $loadReference = null; public ?string $loadNotes = null;

    public function mount(): void { $this->advancePaidOn = now('America/Guayaquil')->toDateString(); $this->loadReceivedOn = $this->advancePaidOn; }
    protected static function requiredPermission(): string { return PermissionName::ManageFuelAdvances->value; }
    public function getTitle(): string { return 'Anticipos y cargas de tanquero'; }
    public function locations(): Collection { return FuelLocation::query()->where('is_active', true)->orderBy('name')->get(); }
    public function advances(): Collection { return FuelAdvance::query()->with('location')->where('status', 'active')->latest('paid_on')->get(); }
    public function loads(): Collection { return FuelTankerLoad::query()->with(['location', 'advance'])->latest('received_on')->limit(30)->get(); }
    /** @return array<string, string> */ public function balance(FuelAdvance $advance): array { $data = app(FuelAdvanceBalanceService::class)->balance($advance); return ['usd' => $data['usd'], 'gallons' => $data['gallons']]; }

    public function saveAdvance(): void
    {
        $data = $this->validate(['advanceLocationId' => ['required', 'integer', 'exists:fuel_locations,id'], 'advanceSupplier' => ['required', 'string', 'max:255'], 'advancePaidOn' => ['required', 'date_format:Y-m-d'], 'advanceAmount' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'], 'advanceGallons' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'], 'advanceUnitCost' => ['required', 'regex:/^\d{1,8}(\.\d{1,4})?$/'], 'advanceReference' => ['nullable', 'string', 'max:128'], 'advanceNotes' => ['nullable', 'string', 'max:1000']]);
        try { app(RegisterFuelAdvance::class)->handle($this->actor(), ['fuel_location_id' => $data['advanceLocationId'], 'supplier' => $data['advanceSupplier'], 'paid_on' => $data['advancePaidOn'], 'amount_paid' => $data['advanceAmount'], 'credited_gallons' => $data['advanceGallons'], 'unit_cost' => $data['advanceUnitCost'], 'reference_number' => $data['advanceReference'] ?? null, 'notes' => $data['advanceNotes'] ?? null]); } catch (InvalidArgumentException $exception) { Notification::make()->title('No se pudo registrar el anticipo.')->body($exception->getMessage())->danger()->send(); return; }
        $this->reset(['advanceLocationId', 'advanceSupplier', 'advanceReference', 'advanceNotes']); $this->advanceAmount = '0.00'; $this->advanceGallons = '0.00'; $this->advanceUnitCost = '0.0000'; Notification::make()->title('Anticipo registrado.')->success()->send();
    }

    public function saveLoad(): void
    {
        $data = $this->validate(['loadLocationId' => ['required', 'integer', 'exists:fuel_locations,id'], 'loadAdvanceId' => ['nullable', 'integer', 'exists:fuel_advances,id'], 'loadSupplier' => ['required', 'string', 'max:255'], 'loadReceivedOn' => ['required', 'date_format:Y-m-d'], 'loadNumber' => ['required', 'string', 'max:128'], 'loadGallons' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'], 'loadAmount' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'], 'loadUnitCost' => ['required', 'regex:/^\d{1,8}(\.\d{1,4})?$/'], 'loadReference' => ['nullable', 'string', 'max:128'], 'loadNotes' => ['nullable', 'string', 'max:1000']]);
        try { app(RegisterFuelTankerLoad::class)->handle($this->actor(), ['fuel_location_id' => $data['loadLocationId'], 'fuel_advance_id' => $data['loadAdvanceId'] ?? null, 'supplier' => $data['loadSupplier'], 'received_on' => $data['loadReceivedOn'], 'load_number' => $data['loadNumber'], 'gallons' => $data['loadGallons'], 'total_amount' => $data['loadAmount'], 'unit_cost' => $data['loadUnitCost'], 'reference_number' => $data['loadReference'] ?? null, 'notes' => $data['loadNotes'] ?? null]); } catch (InvalidArgumentException $exception) { Notification::make()->title('No se pudo registrar la carga.')->body($exception->getMessage())->danger()->send(); return; }
        $this->reset(['loadLocationId', 'loadAdvanceId', 'loadSupplier', 'loadNumber', 'loadReference', 'loadNotes']); $this->loadGallons = '0.00'; $this->loadAmount = '0.00'; $this->loadUnitCost = '0.0000'; Notification::make()->title('Carga de tanquero registrada.')->success()->send();
    }
    private function actor(): User { $user = auth()->user(); abort_unless($user instanceof User, 403); return $user; }
}
