<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Enums\Alerts\AlertStatus;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Aircraft;
use App\Models\Alert;
use App\Models\Flight;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class OperationsDashboard extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationLabel = 'Operaciones';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.section-shell';

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewOperations->value;
    }

    public function getTitle(): string
    {
        return 'Operaciones';
    }

    /**
     * @return array<int, array{label: string, value: int|string}>
     */
    public function summaryItems(): array
    {
        return [
            ['label' => 'Vuelos programados', 'value' => Flight::where('status', FlightStatus::Scheduled->value)->count()],
            ['label' => 'Alertas abiertas', 'value' => Alert::where('status', AlertStatus::Open->value)->count()],
            ['label' => 'Aeronaves activas', 'value' => Aircraft::where('is_active', true)->count()],
        ];
    }
}
