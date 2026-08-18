<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Enums\Fuel\FuelMovementType;
use App\Models\Aircraft;
use App\Models\Flight;
use App\Models\FuelLocation;
use App\Models\FuelMovement;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class FuelReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationLabel = 'Reporte de combustible';
    protected static string|UnitEnum|null $navigationGroup = 'Operacion';
    protected static ?int $navigationSort = 31;
    protected string $view = 'filament.pages.fuel-report';
    public ?string $dateFrom = null; public ?string $dateTo = null; public ?int $locationId = null; public ?int $aircraftId = null; public ?int $flightId = null; public string $type = '';

    public static function canAccess(): bool { return auth()->user()?->can(PermissionName::ViewFuelReports->value) ?? false; }
    public static function shouldRegisterNavigation(): bool { return static::canAccess(); }
    public function getTitle(): string { return 'Reporte de combustible'; }
    public function movements(): Collection { return $this->query()->with(['location', 'aircraft', 'flight.customer', 'createdBy'])->latest('movement_date')->latest('id')->get(); }
    public function totals(): array { $row = $this->query()->selectRaw("COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as accreditation_gallons, COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as supply_gallons, COALESCE(SUM(CASE WHEN type = ? THEN total_cost ELSE 0 END), 0) as accreditation_total, COALESCE(SUM(CASE WHEN type = ? THEN total_cost ELSE 0 END), 0) as supply_total, COALESCE(SUM(total_cost), 0) as grand_total, COUNT(*) as movements_count", [FuelMovementType::Accreditation->value, FuelMovementType::Supply->value, FuelMovementType::Accreditation->value, FuelMovementType::Supply->value])->first(); return $row?->getAttributes() ?? ['accreditation_gallons' => 0, 'supply_gallons' => 0, 'accreditation_total' => 0, 'supply_total' => 0, 'grand_total' => 0, 'movements_count' => 0]; }
    public function locations(): Collection { return FuelLocation::query()->orderBy('name')->get(); } public function aircraft(): Collection { return Aircraft::query()->orderBy('registration')->get(); } public function flights(): Collection { return Flight::query()->with('aircraft')->latest('scheduled_departure_at')->limit(100)->get(); }
    private function query(): Builder { return FuelMovement::query()->when($this->dateFrom, fn (Builder $q) => $q->whereDate('movement_date', '>=', $this->dateFrom))->when($this->dateTo, fn (Builder $q) => $q->whereDate('movement_date', '<=', $this->dateTo))->when($this->locationId, fn (Builder $q) => $q->where('fuel_location_id', $this->locationId))->when($this->aircraftId, fn (Builder $q) => $q->where('aircraft_id', $this->aircraftId))->when($this->flightId, fn (Builder $q) => $q->where('flight_id', $this->flightId))->when($this->type !== '', fn (Builder $q) => $q->where('type', $this->type)); }
}
