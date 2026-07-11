<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Quote;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class QuotesHub extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-currency-dollar';

    protected static ?string $navigationLabel = 'Cotizaciones';

    protected static string|UnitEnum|null $navigationGroup = 'Comercial';

    protected static ?int $navigationSort = 30;

    protected string $view = 'filament.pages.section-shell';

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewQuotes->value;
    }

    public function getTitle(): string
    {
        return 'Cotizaciones';
    }

    /**
     * @return array<int, array{label: string, value: int|string}>
     */
    public function summaryItems(): array
    {
        return [
            ['label' => 'Total', 'value' => Quote::count()],
            ['label' => 'Aprobadas', 'value' => Quote::where('status', 'approved')->count()],
            ['label' => 'Convertidas', 'value' => Quote::where('status', 'converted')->count()],
        ];
    }
}
