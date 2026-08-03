<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Aircraft;
use App\Services\Finance\FlightOperationalReportQuery;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use UnitEnum;

class FlightOperationalReport extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';
    protected static ?string $navigationLabel = 'Reporte operacional de vuelos';
    protected static string|UnitEnum|null $navigationGroup = 'Operacion';
    protected static ?int $navigationSort = 32;
    protected string $view = 'filament.pages.flight-operational-report';

    public ?string $dateFrom = null;
    public ?string $dateTo = null;
    public ?int $aircraftId = null;

    protected static function requiredPermission(): string { return PermissionName::ViewOperations->value; }
    public function getTitle(): string { return 'Reporte operacional de vuelos'; }
    public function rows(): Collection { return app(FlightOperationalReportQuery::class)->get($this->dateFrom, $this->dateTo, $this->aircraftId); }
    public function aircraft(): Collection { return Aircraft::query()->orderBy('registration')->get(); }
}
