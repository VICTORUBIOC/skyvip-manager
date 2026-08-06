<?php

namespace App\Filament\Pages;

use App\Actions\Configuration\SaveAirport;
use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Airport;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use UnitEnum;

class AirportsHub extends Page
{
    use RequiresPanelPermission;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationLabel = 'Aeropuertos';
    protected static string|UnitEnum|null $navigationGroup = 'Configuracion';
    protected static ?int $navigationSort = 10;
    protected string $view = 'filament.pages.airports-hub';
    public string $search = ''; public string $activeFilter = ''; public ?int $airportId = null; public string $code = ''; public string $name = ''; public ?string $city = null; public ?string $country = null; public bool $isActive = true; public ?string $notes = null;
    protected static function requiredPermission(): string { return PermissionName::ViewAirports->value; }
    public function getTitle(): string { return 'Aeropuertos'; }
    public function airports(): Collection { return Airport::query()->withCount(['originRoutes', 'destinationRoutes'])->when($this->search !== '', fn ($q) => $q->where(fn ($s) => $s->where('code', 'like', '%'.$this->search.'%')->orWhere('name', 'like', '%'.$this->search.'%')->orWhere('city', 'like', '%'.$this->search.'%')->orWhere('country', 'like', '%'.$this->search.'%')))->when($this->activeFilter !== '', fn ($q) => $q->where('is_active', $this->activeFilter === 'active'))->orderBy('code')->get(); }
    public function save(): void { $data = $this->validate(['code' => ['required', 'string', 'max:16'], 'name' => ['required', 'string', 'max:255'], 'city' => ['nullable', 'string', 'max:255'], 'country' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string', 'max:1000']]); try { app(SaveAirport::class)->handle($this->actor(), $data + ['is_active' => $this->isActive], $this->airportId ? Airport::query()->findOrFail($this->airportId) : null); } catch (InvalidArgumentException $exception) { Notification::make()->title('No se pudo guardar el aeropuerto.')->body($exception->getMessage())->danger()->send(); return; } $this->resetForm(); Notification::make()->title('Aeropuerto guardado.')->success()->send(); }
    public function edit(int $id): void { $airport = Airport::query()->findOrFail($id); abort_unless($this->actor()->can('update', $airport), 403); $this->airportId = $airport->id; $this->code = $airport->code; $this->name = $airport->name; $this->city = $airport->city; $this->country = $airport->country; $this->isActive = $airport->is_active; $this->notes = $airport->notes; }
    public function resetForm(): void { $this->reset(['airportId', 'code', 'name', 'city', 'country', 'notes']); $this->isActive = true; }
    private function actor(): User { $user = auth()->user(); abort_unless($user instanceof User, 403); return $user; }
}
