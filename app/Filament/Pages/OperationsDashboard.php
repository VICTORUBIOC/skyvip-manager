<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\InteractsWithDashboardPeriod;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Services\Dashboard\OperationsDashboardQuery;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class OperationsDashboard extends Page
{
    use InteractsWithDashboardPeriod;
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationLabel = 'Operaciones';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.operations-dashboard';

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewOperations->value;
    }

    public function getTitle(): string
    {
        return 'Operaciones';
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardData(): array
    {
        return app(OperationsDashboardQuery::class)->get($this->dashboardPeriod());
    }
}
