<?php

namespace App\Filament\Pages;

use App\Enums\Access\PermissionName;
use App\Enums\Finance\FinancialCategory;
use App\Enums\Flights\FlightStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Aircraft;
use App\Models\Flight;
use App\Models\FlightFinancialEntry;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class ManagementDashboard extends Page
{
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
     * @return array<int, array{label: string, value: int|string, tone: string}>
     */
    public function summaryItems(): array
    {
        return [
            [
                'label' => 'Ingresos demo',
                'value' => $this->moneyFor(FinancialCategory::Revenue),
                'tone' => 'primary',
            ],
            [
                'label' => 'Costos directos',
                'value' => $this->moneyFor(FinancialCategory::DirectCost),
                'tone' => 'warning',
            ],
            [
                'label' => 'Margen directo',
                'value' => $this->moneyFor(FinancialCategory::DirectMargin),
                'tone' => 'success',
            ],
            [
                'label' => 'Utilizacion flota',
                'value' => $this->fleetUtilization(),
                'tone' => 'neutral',
            ],
            [
                'label' => 'Cumplimiento demo',
                'value' => $this->scheduleCompliance(),
                'tone' => 'neutral',
            ],
        ];
    }

    /**
     * @return Collection<int, FlightFinancialEntry>
     */
    public function recentMargins(): Collection
    {
        return FlightFinancialEntry::query()
            ->with(['flight.aircraft'])
            ->where('category', FinancialCategory::DirectMargin->value)
            ->latest()
            ->limit(5)
            ->get();
    }

    private function moneyFor(FinancialCategory $category): string
    {
        $cents = FlightFinancialEntry::query()
            ->where('category', $category->value)
            ->get()
            ->sum(fn (FlightFinancialEntry $entry): int => $this->centsFromAmount((string) $entry->amount));

        return 'USD '.$this->formatCents((int) $cents);
    }

    private function fleetUtilization(): string
    {
        $today = now(config('app.timezone'))->toDateString();
        $usedAircraft = Flight::query()
            ->whereDate('scheduled_departure_at', $today)
            ->whereNotNull('aircraft_id')
            ->distinct('aircraft_id')
            ->count('aircraft_id');
        $activeAircraft = Aircraft::where('is_active', true)->count();

        return "{$usedAircraft}/{$activeAircraft}";
    }

    private function scheduleCompliance(): string
    {
        $today = now(config('app.timezone'))->toDateString();
        $total = Flight::query()
            ->whereDate('scheduled_departure_at', $today)
            ->count();
        $completed = Flight::query()
            ->whereDate('scheduled_departure_at', $today)
            ->whereIn('status', [
                FlightStatus::Completed->value,
                FlightStatus::OperationallyClosed->value,
                FlightStatus::AdministrativelyClosed->value,
            ])
            ->count();

        return "{$completed}/{$total}";
    }

    private function centsFromAmount(string $amount): int
    {
        if (preg_match('/^-?\d+(\.\d{1,2})?$/', $amount) !== 1) {
            return 0;
        }

        $sign = str_starts_with($amount, '-') ? -1 : 1;
        $normalized = ltrim($amount, '-');
        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '0');

        return $sign * (((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0'));
    }

    private function formatCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
