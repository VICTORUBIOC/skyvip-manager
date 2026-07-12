<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Quote;
use BackedEnum;
use Filament\Pages\Page;

class QuoteDetail extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $slug = 'quotes/{record}';

    protected string $view = 'filament.pages.quote-detail';

    public Quote $quote;

    public function mount(int|string $record): void
    {
        $this->quote = Quote::query()
            ->with(['customer', 'student', 'aircraft.aircraftModel', 'route.originAirport', 'route.destinationAirport', 'flightType', 'charges', 'flight'])
            ->findOrFail($record);

        abort_unless(auth()->user()?->can('view', $this->quote), 403);
    }

    public function getTitle(): string
    {
        return 'Cotizacion #'.$this->quote->id;
    }

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewQuotes->value;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }
}
