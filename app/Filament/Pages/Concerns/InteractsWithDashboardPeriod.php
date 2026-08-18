<?php

namespace App\Filament\Pages\Concerns;

use App\ValueObjects\DashboardPeriod;
use Filament\Notifications\Notification;
use InvalidArgumentException;

trait InteractsWithDashboardPeriod
{
    public string $dashboardPeriodMode = 'day';

    public ?string $dashboardPeriodValue = null;

    public ?int $flightVariationAircraftId = null;

    public ?int $flightVariationFlightId = null;

    public function filterFlightVariations(?int $aircraftId = null): void
    {
        if ($this->flightVariationAircraftId === $aircraftId) {
            return;
        }

        $this->flightVariationAircraftId = $aircraftId;
        $this->flightVariationFlightId = null;
    }

    public function selectFlightVariation(int $flightId): void
    {
        $this->flightVariationFlightId = $flightId;
    }

    public function applyDashboardPeriod(string $mode, string $value): void
    {
        try {
            $period = DashboardPeriod::fromInput($mode, $value);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title('No se pudo aplicar el período.')
                ->body($exception->getMessage())
                ->warning()
                ->send();

            return;
        }

        $this->dashboardPeriodMode = $period->mode;
        $this->dashboardPeriodValue = $period->input;
        $this->flightVariationFlightId = null;
    }

    public function dashboardPeriod(): DashboardPeriod
    {
        return DashboardPeriod::fromInput(
            $this->dashboardPeriodMode,
            $this->dashboardPeriodValue ?? DashboardPeriod::defaultInputFor($this->dashboardPeriodMode),
        );
    }

    /**
     * @return array{mode: string, value: string, label: string, values: array<string, string>}
     */
    public function dashboardPeriodFilter(): array
    {
        $period = $this->dashboardPeriod();

        return [
            'mode' => $period->mode,
            'value' => $period->input,
            'label' => $period->label(),
            'values' => [
                'day' => $period->mode === 'day' ? $period->input : DashboardPeriod::defaultInputFor('day'),
                'week' => $period->mode === 'week' ? $period->input : DashboardPeriod::defaultInputFor('week'),
                'month' => $period->mode === 'month' ? $period->input : DashboardPeriod::defaultInputFor('month'),
            ],
        ];
    }
}
