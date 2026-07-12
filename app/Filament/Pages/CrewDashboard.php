<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\User;
use App\Services\Dashboard\PilotDashboardQuery;
use BackedEnum;
use Filament\Pages\Page;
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
     * @return array<string, mixed>
     */
    public function dashboardData(): array
    {
        /** @var User $user */
        $user = auth()->user();

        return app(PilotDashboardQuery::class)->get($user);
    }
}
