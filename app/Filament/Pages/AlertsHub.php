<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Alert;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class AlertsHub extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationLabel = 'Alertas';

    protected static string|UnitEnum|null $navigationGroup = 'Operacion';

    protected static ?int $navigationSort = 60;

    protected string $view = 'filament.pages.section-shell';

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewAlerts->value;
    }

    public function getTitle(): string
    {
        return 'Alertas';
    }

    /**
     * @return array<int, array{label: string, value: int|string}>
     */
    public function summaryItems(): array
    {
        return [
            ['label' => 'Abiertas', 'value' => Alert::where('status', AlertStatus::Open->value)->count()],
            ['label' => 'Criticas', 'value' => Alert::where('severity', AlertSeverity::Critical->value)->count()],
        ];
    }
}
