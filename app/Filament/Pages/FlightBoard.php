<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Flight;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class FlightBoard extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static ?string $navigationLabel = 'Vuelos';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.section-shell';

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
}
