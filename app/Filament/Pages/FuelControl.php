<?php

namespace App\Filament\Pages;

use App\Actions\Fuel\SaveFuelMovement;
use App\Enums\Access\PermissionName;
use App\Enums\Fuel\FuelMovementType;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\FuelLocation;
use App\Models\FuelMovement;
use App\Models\Aircraft;
use App\Models\Flight;
use App\Models\User;
use App\ValueObjects\Fuel\FuelMovementData;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use UnitEnum;

class FuelControl extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-beaker';
    protected static ?string $navigationLabel = 'Control de combustible';
    protected static string|UnitEnum|null $navigationGroup = 'Operacion';
    protected static ?int $navigationSort = 30;
    protected string $view = 'filament.pages.fuel-control';

    public ?int $locationId = null;
    public ?int $movementId = null;
    public string $movementType = 'accreditation';
    public ?int $aircraftId = null;
    public ?int $flightId = null;
    public string $movementDate = '';
    public string $gallons = '0';
    public string $unitCost = '0';
    public ?string $notes = null;

    public function mount(): void
    {
        $this->movementDate = now('America/Guayaquil')->toDateString();
    }

    protected static function requiredPermission(): string { return PermissionName::RecordFuelMovements->value; }
    public function getTitle(): string { return 'Control de combustible'; }

    public function saveAccreditation(): void
    {
        $data = $this->validate([
            'locationId' => ['required', 'integer', 'exists:fuel_locations,id'],
            'movementType' => ['required', 'in:accreditation,supply'],
            'aircraftId' => ['nullable', 'required_if:movementType,supply', 'integer', 'exists:aircraft,id'],
            'flightId' => ['nullable', 'required_if:movementType,supply', 'integer', 'exists:flights,id'],
            'movementDate' => ['required', 'date_format:Y-m-d'],
            'gallons' => ['required', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
            'unitCost' => ['required', 'regex:/^\d{1,6}(\.\d{1,4})?$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $type = FuelMovementType::from($data['movementType']);
            $movement = $this->movementId === null ? null : FuelMovement::query()->where('type', $type)->findOrFail($this->movementId);
            app(SaveFuelMovement::class)->handle($this->actor(), new FuelMovementData(
                fuelLocationId: $data['locationId'], type: $type,
                quantity: $data['gallons'], occurredAt: CarbonImmutable::parse($data['movementDate'], 'America/Guayaquil'),
                aircraftId: $data['aircraftId'] ?? null, flightId: $data['flightId'] ?? null,
                unitCost: $data['unitCost'], notes: $data['notes'] ?? null, movementDate: $data['movementDate'],
            ), $movement);
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo registrar la acreditación.')->body($exception->getMessage())->danger()->send(); return;
        }

        $this->reset(['locationId', 'movementId', 'aircraftId', 'flightId', 'notes']); $this->movementType = 'accreditation'; $this->gallons = '0'; $this->unitCost = '0';
        Notification::make()->title('Movimiento guardado.')->success()->send();
    }

    public function editAccreditation(int $movementId): void
    {
        $movement = FuelMovement::query()->where('type', FuelMovementType::Accreditation)->findOrFail($movementId);
        abort_unless($this->actor()->can('update', $movement), 403);
        $this->movementId = $movement->id; $this->locationId = $movement->fuel_location_id;
        $this->movementDate = $movement->movement_date?->format('Y-m-d') ?? $movement->occurred_at->format('Y-m-d');
        $this->gallons = $movement->quantity; $this->unitCost = $movement->unit_cost ?? '0'; $this->notes = $movement->notes;
    }

    public function locations(): Collection { return FuelLocation::query()->where('is_active', true)->orderBy('name')->get(); }
    public function aircraft(): Collection { return Aircraft::query()->orderBy('registration')->get(); }
    public function flights(): Collection { return Flight::query()->with('aircraft')->latest('scheduled_departure_at')->limit(100)->get(); }
    public function movements(): Collection { return FuelMovement::query()->with(['location', 'aircraft', 'flight', 'createdBy'])->latest('movement_date')->latest('id')->limit(30)->get(); }
    private function actor(): User { $user = auth()->user(); abort_unless($user instanceof User, 403); return $user; }
}
