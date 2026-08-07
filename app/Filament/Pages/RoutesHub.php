<?php

namespace App\Filament\Pages;

use App\Actions\Configuration\CreateReverseRoute;
use App\Actions\Configuration\SaveAirport;
use App\Actions\Configuration\SaveRoute;
use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Airport;
use App\Models\Route;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use UnitEnum;

class RoutesHub extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map';

    protected static ?string $navigationLabel = 'Rutas';

    protected static string|UnitEnum|null $navigationGroup = 'Configuracion';

    protected static ?int $navigationSort = 11;

    protected string $view = 'filament.pages.routes-hub';

    public string $search = '';

    public string $activeFilter = '';

    public ?int $routeId = null;

    public ?int $originAirportId = null;

    public ?int $destinationAirportId = null;

    public string $name = '';

    public bool $isActive = true;

    public ?string $notes = null;

    public ?int $reverseRouteId = null;

    public string $reverseName = '';

    public bool $reverseIsActive = true;

    public ?string $reverseNotes = null;

    public string $quickCode = '';

    public string $quickName = '';

    public ?string $quickCity = null;

    public ?string $quickCountry = null;

    public string $quickTarget = 'origin';

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewRoutes->value;
    }

    public function getTitle(): string
    {
        return 'Rutas';
    }

    public function airports(): Collection
    {
        return Airport::query()->where('is_active', true)->orderBy('code')->get();
    }

    public function routeList(): Collection
    {
        $routes = Route::query()
            ->with(['originAirport', 'destinationAirport'])
            ->when($this->search !== '', fn ($q) => $q->where(fn ($s) => $s->where('name', 'like', '%'.$this->search.'%')->orWhereHas('originAirport', fn ($a) => $a->where('code', 'like', '%'.$this->search.'%')->orWhere('city', 'like', '%'.$this->search.'%'))->orWhereHas('destinationAirport', fn ($a) => $a->where('code', 'like', '%'.$this->search.'%')->orWhere('city', 'like', '%'.$this->search.'%'))))
            ->when($this->activeFilter !== '', fn ($q) => $q->where('is_active', $this->activeFilter === 'active'))
            ->latest()
            ->get();

        $reverseRoutes = Route::query()
            ->with(['originAirport', 'destinationAirport'])
            ->whereIn('origin_airport_id', $routes->pluck('destination_airport_id')->unique())
            ->whereIn('destination_airport_id', $routes->pluck('origin_airport_id')->unique())
            ->get()
            ->keyBy(fn (Route $route): string => $route->origin_airport_id.':'.$route->destination_airport_id);

        return $routes->each(function (Route $route) use ($reverseRoutes): void {
            $route->setRelation(
                'reverseRoute',
                $reverseRoutes->get($route->destination_airport_id.':'.$route->origin_airport_id),
            );
        });
    }

    public function save(): void
    {
        $data = $this->validate(['originAirportId' => ['required', 'integer', 'exists:airports,id'], 'destinationAirportId' => ['required', 'integer', 'exists:airports,id', 'different:originAirportId'], 'name' => ['required', 'string', 'max:255'], 'notes' => ['nullable', 'string', 'max:1000']]);
        try {
            app(SaveRoute::class)->handle($this->actor(), ['origin_airport_id' => $data['originAirportId'], 'destination_airport_id' => $data['destinationAirportId'], 'name' => $data['name'], 'is_active' => $this->isActive, 'notes' => $data['notes'] ?? null], $this->routeId ? Route::query()->findOrFail($this->routeId) : null);
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo guardar la ruta.')->body($exception->getMessage())->danger()->send();

            return;
        } $this->resetForm();
        Notification::make()->title('Ruta guardada.')->success()->send();
    }

    public function edit(int $id): void
    {
        $route = Route::query()->findOrFail($id);
        abort_unless($this->actor()->can('update', $route), 403);

        $this->routeId = $route->id;
        $this->originAirportId = $route->origin_airport_id;
        $this->destinationAirportId = $route->destination_airport_id;
        $this->name = $route->name;
        $this->isActive = $route->is_active;
        $this->notes = $route->notes;

        $this->dispatch('open-route-modal', id: $route->id);
    }

    public function prepareReverse(int $id): void
    {
        $route = Route::query()->with(['originAirport', 'destinationAirport'])->findOrFail($id);
        abort_unless($this->actor()->can('createReverse', $route), 403);
        $existing = Route::query()->where('origin_airport_id', $route->destination_airport_id)->where('destination_airport_id', $route->origin_airport_id)->first();
        if ($existing) {
            Notification::make()->title('La ruta inversa ya existe.')->body($existing->name)->warning()->send();

            return;
        } $this->reverseRouteId = $route->id;
        $this->reverseName = '';
        $this->reverseIsActive = true;
        $this->reverseNotes = null;
    }

    public function cancelReverse(): void
    {
        $this->reset(['reverseRouteId', 'reverseName', 'reverseNotes']);
        $this->reverseIsActive = true;
    }

    public function createReverse(): void
    {
        $data = $this->validate(['reverseName' => ['required', 'string', 'max:255'], 'reverseNotes' => ['nullable', 'string', 'max:1000']]);
        try {
            app(CreateReverseRoute::class)->handle($this->actor(), Route::query()->findOrFail($this->reverseRouteId), ['name' => $data['reverseName'], 'is_active' => $this->reverseIsActive, 'notes' => $data['reverseNotes'] ?? null]);
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo crear la ruta inversa.')->body($exception->getMessage())->danger()->send();

            return;
        } $this->reset(['reverseRouteId', 'reverseName', 'reverseNotes']);
        Notification::make()->title('Ruta inversa creada.')->success()->send();
    }

    public function createQuickAirport(): void
    {
        $data = $this->validate(['quickCode' => ['required', 'string', 'max:16'], 'quickName' => ['required', 'string', 'max:255'], 'quickCity' => ['nullable', 'string', 'max:255'], 'quickCountry' => ['nullable', 'string', 'max:255'], 'quickTarget' => ['required', 'in:origin,destination']]);
        try {
            $airport = app(SaveAirport::class)->handle($this->actor(), ['code' => $data['quickCode'], 'name' => $data['quickName'], 'city' => $data['quickCity'] ?? null, 'country' => $data['quickCountry'] ?? null, 'is_active' => true]);
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo crear el aeropuerto.')->body($exception->getMessage())->danger()->send();

            return;
        } $this->{$data['quickTarget'].'AirportId'} = $airport->id;
        $this->reset(['quickCode', 'quickName', 'quickCity', 'quickCountry']);
        Notification::make()->title('Aeropuerto creado y seleccionado.')->success()->send();
    }

    public function resetForm(): void
    {
        $this->reset(['routeId', 'originAirportId', 'destinationAirportId', 'name', 'notes']);
        $this->isActive = true;
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
