<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Services\Dashboard\MaintenanceDashboardQuery;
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

    protected string $view = 'filament.pages.maintenance-dashboard';

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewMaintenance->value;
    }

    public function getTitle(): string
    {
        return 'Mantenimiento';
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardData(): array
    {
        return app(MaintenanceDashboardQuery::class)->get();
    }
}
