<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Enums\Maintenance\MaintenanceEventStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\MaintenanceEvent;
use App\Models\MaintenanceRule;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class MaintenanceHub extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationLabel = 'Mantenimiento';

    protected static string|UnitEnum|null $navigationGroup = 'Tecnico';

    protected static ?int $navigationSort = 50;

    protected string $view = 'filament.pages.section-shell';

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewMaintenance->value;
    }

    public function getTitle(): string
    {
        return 'Mantenimiento';
    }

    /**
     * @return array<int, array{label: string, value: int|string}>
     */
    public function summaryItems(): array
    {
        return [
            ['label' => 'Reglas demo', 'value' => MaintenanceRule::where('is_active', true)->count()],
            ['label' => 'Eventos abiertos', 'value' => MaintenanceEvent::where('status', MaintenanceEventStatus::Open->value)->count()],
        ];
    }
}
