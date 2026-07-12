<?php

namespace Database\Seeders;

use App\Models\Aircraft;
use App\Models\AircraftHourlyRate;
use App\Models\AircraftModel;
use App\Models\AircraftRouteEstimate;
use App\Models\Airport;
use App\Models\Route;
use App\Models\TariffPaymentMethod;
use App\Models\TariffSurcharge;
use App\Models\TariffVersion;
use Illuminate\Database\Seeder;

class TariffDataSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array<string, mixed> $data */
        $data = require database_path('seeders/data/tarifario_skyvip.php');

        $tariffData = $data['tariff_version'];
        $tariff = TariffVersion::query()->updateOrCreate(
            ['name' => $tariffData['name']],
            [
                'starts_on' => $tariffData['starts_on'],
                'currency' => $tariffData['currency'],
                'tax_percentage' => $data['tax_percentage'],
                'is_active' => $tariffData['is_active'],
                'notes' => $tariffData['notes'],
            ],
        );

        foreach ($data['payment_methods'] as $method) {
            TariffPaymentMethod::query()->updateOrCreate(
                ['tariff_version_id' => $tariff->id, 'code' => $method['code']],
                [
                    'name' => $method['name'],
                    'discount_percentage' => $method['discount_percentage'],
                    'surcharge_percentage' => $method['surcharge_percentage'],
                    'amount' => $method['amount'],
                    'is_active' => $method['is_active'],
                    'notes' => $method['notes'],
                ],
            );
        }

        foreach ($data['aircraft'] as $aircraftData) {
            $model = AircraftModel::query()->updateOrCreate(
                [
                    'manufacturer' => $aircraftData['manufacturer'],
                    'name' => $aircraftData['model'],
                    'variant' => $aircraftData['variant'],
                ],
                [
                    'icao_type_code' => $aircraftData['icao_type_code'],
                    'notes' => 'Modelo creado por importacion normalizada de tarifario.',
                ],
            );

            $aircraft = Aircraft::query()->updateOrCreate(
                ['registration' => $aircraftData['registration']],
                [
                    'aircraft_model_id' => $model->id,
                    'display_name' => $aircraftData['display_name'],
                    'is_active' => true,
                    'notes' => $aircraftData['notes'],
                ],
            );

            AircraftHourlyRate::query()->updateOrCreate(
                ['tariff_version_id' => $tariff->id, 'aircraft_id' => $aircraft->id],
                [
                    'hourly_rate' => $aircraftData['hourly_rate'],
                    'minimum_hours' => $aircraftData['minimum_hours'],
                    'currency' => $tariff->currency,
                    'notes' => $aircraftData['notes'],
                ],
            );

            foreach ($aircraftData['routes'] as $routeData) {
                $route = $this->route($routeData);
                $minutes = $this->hoursToMinutes($routeData['hours']);

                AircraftRouteEstimate::query()->updateOrCreate(
                    [
                        'tariff_version_id' => $tariff->id,
                        'aircraft_id' => $aircraft->id,
                        'route_id' => $route->id,
                    ],
                    [
                        'estimated_flight_minutes' => $minutes,
                        'estimated_hobbs_minutes' => $minutes,
                        'notes' => trim(implode(' ', array_filter([
                            'Region Excel: '.$routeData['region'].'.',
                            $routeData['notes'] ?? null,
                            'Hobbs provisional igual a tiempo del Excel; el archivo no separa Hobbs y Flight.',
                        ]))),
                    ],
                );
            }
        }

        foreach ($data['surcharges'] as $surcharge) {
            $aircraft = Aircraft::query()->where('registration', $surcharge['aircraft_registration'])->first();
            $route = Route::query()->where('name', $surcharge['route_name'])->first();

            TariffSurcharge::query()->updateOrCreate(
                ['tariff_version_id' => $tariff->id, 'code' => $surcharge['code']],
                [
                    'aircraft_id' => $aircraft?->id,
                    'route_id' => $route?->id,
                    'name' => $surcharge['name'],
                    'amount' => $surcharge['amount'],
                    'percentage' => $surcharge['percentage'],
                    'is_active' => $surcharge['is_active'],
                    'notes' => $surcharge['notes'],
                ],
            );
        }
    }

    /**
     * @param  array<string, string>  $routeData
     */
    private function route(array $routeData): Route
    {
        $origin = Airport::query()->updateOrCreate(
            ['code' => 'GYE'],
            [
                'name' => 'Guayaquil',
                'city' => 'Guayaquil',
                'country' => 'Ecuador',
                'is_active' => true,
                'notes' => 'Codigo de origen tomado de rutas del tarifario.',
            ],
        );

        $destination = Airport::query()->updateOrCreate(
            ['code' => $routeData['destination_code']],
            [
                'name' => $routeData['destination_name'],
                'city' => $routeData['destination_name'],
                'country' => 'Ecuador',
                'is_active' => true,
                'notes' => 'Destino normalizado desde ruta del tarifario.',
            ],
        );

        return Route::query()->updateOrCreate(
            [
                'origin_airport_id' => $origin->id,
                'destination_airport_id' => $destination->id,
            ],
            [
                'name' => $routeData['name'],
                'is_active' => true,
                'notes' => 'Ruta ida y vuelta segun tarifario Excel.',
            ],
        );
    }

    private function hoursToMinutes(string $hours): int
    {
        [$whole, $decimal] = array_pad(explode('.', $hours, 2), 2, '0');

        return ((int) $whole * 60) + intdiv(((int) str_pad($decimal, 2, '0') * 60) + 50, 100);
    }
}
