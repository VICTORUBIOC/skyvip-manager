<?php

namespace App\Filament\Pages;

use App\Actions\Maintenance\UpdateAircraftOperationalSettings;
use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Aircraft;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class AircraftOperationalSettings extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationLabel = 'Parámetros de aeronaves';

    protected static string|UnitEnum|null $navigationGroup = 'Configuracion';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.aircraft-operational-settings';

    public ?int $aircraftId = null;

    public string $fuelUnitCost = '0.0000';

    public string $aircraftHourlyCost = '0.0000';

    public string $currentHobbsHours = '0.00';

    public string $currentFlightHours = '0.00';

    public function mount(): void
    {
        $aircraft = $this->aircraft()->first();

        if ($aircraft instanceof Aircraft) {
            $this->hydrateForm($aircraft);
        }
    }

    protected static function requiredPermission(): string
    {
        return PermissionName::ManageAircraftOperationalSettings->value;
    }

    public function getTitle(): string
    {
        return 'Parámetros operacionales de aeronaves';
    }

    public function updatedAircraftId(): void
    {
        $aircraft = $this->selectedAircraft();

        if ($aircraft instanceof Aircraft) {
            $this->hydrateForm($aircraft);
        }
    }

    public function save(): void
    {
        $validated = $this->validate([
            'aircraftId' => ['required', 'integer', 'exists:aircraft,id'],
            'fuelUnitCost' => ['required', 'regex:/^\d{1,8}(\.\d{1,4})?$/'],
            'aircraftHourlyCost' => ['required', 'regex:/^\d{1,8}(\.\d{1,4})?$/'],
            'currentHobbsHours' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'currentFlightHours' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
        ]);

        $aircraft = Aircraft::query()->findOrFail($validated['aircraftId']);

        app(UpdateAircraftOperationalSettings::class)->handle($this->actor(), $aircraft, [
            'fuel_unit_cost' => $validated['fuelUnitCost'],
            'aircraft_hourly_cost' => $validated['aircraftHourlyCost'],
            'current_hobbs_hours' => $validated['currentHobbsHours'],
            'current_flight_hours' => $validated['currentFlightHours'],
        ]);

        $this->hydrateForm($aircraft->refresh());

        Notification::make()
            ->title('Parámetros de aeronave actualizados.')
            ->success()
            ->send();
    }

    /**
     * @return Collection<int, Aircraft>
     */
    public function aircraft(): Collection
    {
        return Aircraft::query()
            ->with('aircraftModel')
            ->orderBy('registration')
            ->get();
    }

    private function selectedAircraft(): ?Aircraft
    {
        if ($this->aircraftId === null) {
            return null;
        }

        return Aircraft::query()->find($this->aircraftId);
    }

    private function hydrateForm(Aircraft $aircraft): void
    {
        $this->aircraftId = $aircraft->id;
        $this->fuelUnitCost = $aircraft->fuel_unit_cost ?? '0.0000';
        $this->aircraftHourlyCost = $aircraft->aircraft_hourly_cost ?? '0.0000';
        $this->currentHobbsHours = $aircraft->current_hobbs_hours;
        $this->currentFlightHours = $aircraft->current_flight_hours;
    }

    private function actor(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
