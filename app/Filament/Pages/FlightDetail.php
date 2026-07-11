<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Flight;
use BackedEnum;
use Filament\Pages\Page;

class FlightDetail extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static ?string $slug = 'flights/{record}';

    protected string $view = 'filament.pages.flight-detail';

    public Flight $flight;

    public function mount(int|string $record): void
    {
        $this->flight = Flight::query()
            ->with([
                'quote',
                'customer',
                'student',
                'aircraft',
                'route',
                'flightType',
                'pilot',
                'instructor',
                'parameters',
                'checklists',
                'statusHistory',
            ])
            ->findOrFail($record);

        abort_unless(auth()->user()?->can('view', $this->flight), 403);
    }

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewFlights->value;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function getTitle(): string
    {
        return 'Vuelo '.$this->flight->id;
    }
}
