<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Checklists\ChecklistStatus;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Alert;
use App\Models\Flight;
use App\Models\FlightChecklist;
use App\Models\Pilot;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use UnitEnum;

class CrewDashboard extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Tripulacion';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.crew-dashboard';

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewCrewDashboard->value;
    }

    public function getTitle(): string
    {
        return 'Tripulacion';
    }

    /**
     * @return array<int, array{label: string, value: int|string, tone: string}>
     */
    public function summaryItems(): array
    {
        $flightIds = $this->assignedFlightIds();

        return [
            [
                'label' => 'Proximos vuelos',
                'value' => $this->upcomingFlightsQuery()->count(),
                'tone' => 'primary',
            ],
            [
                'label' => 'Checklists pendientes',
                'value' => FlightChecklist::query()
                    ->whereIn('flight_id', $flightIds)
                    ->where('status', '!=', ChecklistStatus::Completed->value)
                    ->count(),
                'tone' => 'warning',
            ],
            [
                'label' => 'Horas demo',
                'value' => $this->registeredHours($flightIds),
                'tone' => 'success',
            ],
            [
                'label' => 'Alertas asignadas',
                'value' => Alert::where('assigned_to_user_id', auth()->id())
                    ->where('status', AlertStatus::Open->value)
                    ->count(),
                'tone' => 'danger',
            ],
        ];
    }

    /**
     * @return Collection<int, Flight>
     */
    public function upcomingFlights(): Collection
    {
        return $this->upcomingFlightsQuery()
            ->with(['aircraft', 'route'])
            ->limit(6)
            ->get();
    }

    /**
     * @return Collection<int, Alert>
     */
    public function assignedAlerts(): Collection
    {
        return Alert::query()
            ->where('assigned_to_user_id', auth()->id())
            ->where('status', AlertStatus::Open->value)
            ->latest()
            ->limit(5)
            ->get();
    }

    private function currentPilot(): ?Pilot
    {
        return Pilot::query()
            ->where('user_id', auth()->id())
            ->first();
    }

    /**
     * @return SupportCollection<int, int>
     */
    private function assignedFlightIds(): SupportCollection
    {
        $pilot = $this->currentPilot();

        if (! $pilot instanceof Pilot) {
            return collect();
        }

        return Flight::query()
            ->where(function ($query) use ($pilot): void {
                $query->where('pilot_id', $pilot->id)
                    ->orWhere('instructor_id', $pilot->id);
            })
            ->pluck('id');
    }

    private function upcomingFlightsQuery()
    {
        return Flight::query()
            ->whereIn('id', $this->assignedFlightIds())
            ->where('scheduled_departure_at', '>=', now())
            ->whereIn('status', [
                FlightStatus::Scheduled->value,
                FlightStatus::Confirmed->value,
                FlightStatus::InProgress->value,
            ])
            ->orderBy('scheduled_departure_at');
    }

    /**
     * @param  SupportCollection<int, int>  $flightIds
     */
    private function registeredHours(SupportCollection $flightIds): string
    {
        $minutes = Flight::query()
            ->with('parameters')
            ->whereIn('id', $flightIds)
            ->get()
            ->sum(fn (Flight $flight): int => (int) ($flight->parameters?->flight_minutes ?? 0));

        $hundredths = intdiv(((int) $minutes * 100) + 30, 60);

        return intdiv($hundredths, 100).'.'.str_pad((string) ($hundredths % 100), 2, '0');
    }
}
