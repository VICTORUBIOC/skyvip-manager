<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\WaitingTimeSetting;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use UnitEnum;

class WaitingTimeSettings extends Page
{
    use RequiresPanelPermission;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationLabel = 'Configuración de espera';
    protected static string|UnitEnum|null $navigationGroup = 'Configuracion';
    protected string $view = 'filament.pages.waiting-time-settings';
    public string $hourlyRate = '0.0000'; public int $graceMinutes = 0; public bool $isBillable = true; public bool $isInternalCost = false; public bool $isTaxable = false; public bool $isActive = true; public string $effectiveFrom = ''; public ?string $effectiveUntil = null; public ?string $notes = null;
    public function mount(): void { $this->effectiveFrom = now('America/Guayaquil')->toDateString(); }
    protected static function requiredPermission(): string { return PermissionName::ManageAircraftOperationalSettings->value; }
    public function getTitle(): string { return 'Configuración de horas de espera'; }
    public function settings() { return WaitingTimeSetting::query()->latest('effective_from')->get(); }
    public function save(): void { $data = $this->validate(['hourlyRate' => ['required', 'regex:/^\d{1,8}(\.\d{1,4})?$/'], 'graceMinutes' => ['required', 'integer', 'min:0', 'max:1440'], 'effectiveFrom' => ['required', 'date_format:Y-m-d'], 'effectiveUntil' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effectiveFrom'], 'notes' => ['nullable', 'string', 'max:1000']]); if (! $this->isBillable && ! $this->isInternalCost) { $this->addError('isBillable', 'Seleccione cobro al cliente, costo interno o ambos.'); return; } WaitingTimeSetting::query()->create(['hourly_rate' => $data['hourlyRate'], 'grace_minutes' => $data['graceMinutes'], 'is_billable' => $this->isBillable, 'is_internal_cost' => $this->isInternalCost, 'is_taxable' => $this->isTaxable, 'is_active' => $this->isActive, 'effective_from' => $data['effectiveFrom'], 'effective_until' => $data['effectiveUntil'] ?? null, 'notes' => $data['notes'] ?? null]); $this->hourlyRate = '0.0000'; $this->graceMinutes = 0; $this->notes = null; Notification::make()->title('Configuración de espera guardada.')->success()->send(); }
}
