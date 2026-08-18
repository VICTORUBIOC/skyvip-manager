<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\InteractsWithDashboardPeriod;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Services\Dashboard\ManagementDashboardQuery;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class ManagementDashboard extends Page
{
    use InteractsWithDashboardPeriod;
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationLabel = 'Gerencia';

    protected static string|UnitEnum|null $navigationGroup = 'Comercial';

    protected static ?int $navigationSort = 15;

    protected string $view = 'filament.pages.management-dashboard';

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewManagementDashboard->value;
    }

    public function getTitle(): string
    {
        return 'Gerencia';
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardData(): array
    {
        return app(ManagementDashboardQuery::class)->get(
            $this->dashboardPeriod(),
            $this->flightVariationAircraftId,
        );
    }
}
