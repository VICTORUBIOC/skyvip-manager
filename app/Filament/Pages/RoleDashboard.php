<?php

namespace App\Filament\Pages;

use App\Enums\Access\RoleName;
use App\Models\User;
use Filament\Pages\Dashboard;
use Filament\Panel;

class RoleDashboard extends Dashboard
{
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'dashboard';
    }

    public function mount()
    {
        /** @var User $user */
        $user = auth()->user();

        return $this->redirect($this->dashboardUrlFor($user), navigate: true);
    }

    private function dashboardUrlFor(User $user): string
    {
        if ($user->hasRole(RoleName::Management->value)) {
            return ManagementDashboard::getUrl(panel: 'admin', isAbsolute: false);
        }

        if ($user->hasAnyRole([RoleName::Pilot->value, RoleName::Instructor->value])) {
            return CrewDashboard::getUrl(panel: 'admin', isAbsolute: false);
        }

        if ($user->hasRole(RoleName::Maintenance->value)) {
            return MaintenanceHub::getUrl(panel: 'admin', isAbsolute: false);
        }

        return OperationsDashboard::getUrl(panel: 'admin', isAbsolute: false);
    }
}
