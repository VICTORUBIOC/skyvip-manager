<?php

namespace App\Services\Finance;

use App\Models\Flight;
use App\ValueObjects\DashboardPeriod;
use App\ValueObjects\DecimalQuantity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final readonly class OperationalCostPeriodQuery
{
    public function __construct(private FlightCostingService $costing) {}

    /**
     * @return Collection<int, array{flight_id: int, aircraft_id: int|null, operational_date: string, label: string, flight_date: string, flight_time: string, pilot: string, route: string, departure_time: string, arrival_time: string, cost_cents: int, estimated_cost_cents: int, variation_cents: int, variation_within_margin: bool, additional_fuel_cents: int, fuel_hundredths: int}>
     */
    public function get(DashboardPeriod $period): Collection
    {
        return Flight::query()
            ->with([
                'aircraft',
                'pilot',
                'route',
                'parameters',
                'quote.associatedCosts',
                'quote.collectionPayments',
                'waitingTimes',
                'operationalExpenses',
                'inFlightRefills',
                'collectionPayments',
            ])
            ->whereNotNull('operationally_closed_at')
            ->where(function (Builder $query) use ($period): void {
                $query
                    ->whereBetween('actual_departure_at', [$period->startsAt->utc(), $period->endsAt->utc()])
                    ->orWhereBetween('operationally_closed_at', [$period->startsAt->utc(), $period->endsAt->utc()])
                    ->orWhereBetween('administratively_closed_at', [$period->startsAt->utc(), $period->endsAt->utc()])
                    ->orWhereBetween('scheduled_departure_at', [$period->startsAt->utc(), $period->endsAt->utc()]);
            })
            ->get()
            ->map(fn (Flight $flight): array => $this->row($flight));
    }

    /**
     * @return array{flight_id: int, aircraft_id: int|null, operational_date: string, label: string, flight_date: string, flight_time: string, pilot: string, route: string, departure_time: string, arrival_time: string, cost_cents: int, estimated_cost_cents: int, variation_cents: int, variation_within_margin: bool, additional_fuel_cents: int, fuel_hundredths: int}
     */
    private function row(Flight $flight): array
    {
        $summary = $this->costing->summary($flight);
        $operationalAt = $flight->actual_departure_at
            ?? $flight->operationally_closed_at
            ?? $flight->administratively_closed_at
            ?? $flight->scheduled_departure_at;
        $visibleAt = $operationalAt?->timezone(config('app.timezone'));
        $departureAt = ($flight->actual_departure_at ?? $flight->scheduled_departure_at)?->timezone(config('app.timezone'));
        $arrivalAt = ($flight->actual_arrival_at ?? $flight->scheduled_arrival_at)?->timezone(config('app.timezone'));

        return [
            'flight_id' => $flight->id,
            'aircraft_id' => $flight->aircraft_id,
            'operational_date' => $visibleAt?->toDateString() ?? '',
            'label' => '#'.$flight->id.' · '.($visibleAt?->format('H:i') ?? '--:--'),
            'flight_date' => $visibleAt?->format('d/m/Y') ?? 'Fecha pendiente',
            'flight_time' => $visibleAt?->format('H:i') ?? '--:--',
            'pilot' => $flight->pilot?->name ?? 'Sin asignar',
            'route' => $flight->route?->name
                ?? data_get($flight->quote?->pricing_snapshot, 'historical_source.route_reference')
                ?? 'Sin ruta',
            'departure_time' => $departureAt?->format('H:i') ?? '--:--',
            'arrival_time' => $arrivalAt?->format('H:i') ?? '--:--',
            'cost_cents' => $this->cents((string) $summary['real_cost']),
            'estimated_cost_cents' => $this->cents((string) $summary['estimated_cost']),
            'variation_cents' => $this->signedCents((string) $summary['deviation_amount']),
            'variation_within_margin' => (bool) data_get($flight->quote?->pricing_snapshot, 'historical_cost_variation.within_margin', false),
            'additional_fuel_cents' => $this->cents((string) $summary['additional_refill_cost']),
            'fuel_hundredths' => $this->fuelHundredths($flight),
        ];
    }

    private function cents(string $value): int
    {
        return DecimalQuantity::fromString($value, 'Costo operacional')->minorUnits;
    }

    private function signedCents(string $value): int
    {
        $isNegative = str_starts_with($value, '-');
        $cents = $this->cents(ltrim($value, '-'));

        return $isNegative ? -$cents : $cents;
    }

    private function fuelHundredths(Flight $flight): int
    {
        if ($flight->parameters?->fuel_consumed !== null) {
            return $this->quantityHundredths((string) $flight->parameters->fuel_consumed);
        }

        return $flight->inFlightRefills
            ->sum(fn ($refill): int => $this->quantityHundredths((string) $refill->quantity));
    }

    private function quantityHundredths(string $value): int
    {
        try {
            return DecimalQuantity::fromString($value, 'Combustible consumido')->minorUnits;
        } catch (\InvalidArgumentException) {
            return 0;
        }
    }
}
