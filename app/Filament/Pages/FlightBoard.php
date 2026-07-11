<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Flight;
use App\Services\Scheduling\FlightAgendaQuery;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use UnitEnum;

class FlightBoard extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static ?string $navigationLabel = 'Vuelos';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion';

    protected static ?int $navigationSort = 20;

    public string $viewMode = 'day';

    public string $selectedDate = '';

    protected string $view = 'filament.pages.flight-board';

    public function mount(): void
    {
        $this->selectedDate = CarbonImmutable::now('America/Guayaquil')->toDateString();
    }

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewFlights->value;
    }

    public function getTitle(): string
    {
        return 'Vuelos';
    }

    /**
     * @return array<int, array{label: string, value: int|string}>
     */
    public function summaryItems(): array
    {
        return [
            ['label' => 'Programados', 'value' => Flight::where('status', FlightStatus::Scheduled->value)->count()],
            ['label' => 'En operacion', 'value' => Flight::where('status', FlightStatus::InProgress->value)->count()],
            ['label' => 'Cerrados', 'value' => Flight::where('status', FlightStatus::AdministrativelyClosed->value)->count()],
        ];
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['day', 'week'], true)) {
            $this->viewMode = $mode;
        }
    }

    /**
     * @return Collection<int, Flight>
     */
    public function agendaFlights(): Collection
    {
        $date = CarbonImmutable::parse($this->selectedDate, 'America/Guayaquil');
        $query = app(FlightAgendaQuery::class);

        return $this->viewMode === 'week'
            ? $query->forWeek($date, auth()->user())
            : $query->forDay($date, auth()->user());
    }
}
