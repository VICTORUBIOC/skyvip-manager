<?php

use App\Actions\Alerts\EvaluateFlightAlertsAction;
use App\Enums\Flights\FlightStatus;
use App\Models\Flight;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('skyvip:demo:restore {--force : Run without confirmation}', function () {
    if (! $this->option('force') && ! $this->confirm('Restaurar datos ficticios de demo sin borrar datos existentes?')) {
        $this->warn('Restauracion de demo cancelada.');

        return 1;
    }

    $this->call('db:seed', [
        '--class' => RolesAndPermissionsSeeder::class,
        '--no-interaction' => true,
    ]);
    $this->call('db:seed', [
        '--class' => DemoDataSeeder::class,
        '--no-interaction' => true,
    ]);

    $this->info('Datos ficticios de demo restaurados con seeders idempotentes. No se borraron tablas.');

    return 0;
})->purpose('Restore only fictitious SKY VIP demo data without truncating tables');

Artisan::command('skyvip:evaluate-alerts', function () {
    $evaluateFlightAlerts = app(EvaluateFlightAlertsAction::class);
    $evaluated = 0;

    Flight::query()
        ->whereIn('status', [
            FlightStatus::PendingAssignment->value,
            FlightStatus::Scheduled->value,
            FlightStatus::PreFlight->value,
            FlightStatus::Authorized->value,
            FlightStatus::InFlight->value,
            FlightStatus::Landed->value,
            FlightStatus::PostFlight->value,
            FlightStatus::OperationallyClosed->value,
        ])
        ->with(['aircraft', 'flightType', 'checklists.items', 'maintenanceEvents.rule'])
        ->chunkById(100, function ($flights) use ($evaluateFlightAlerts, &$evaluated): void {
            foreach ($flights as $flight) {
                $evaluateFlightAlerts->handle($flight);
                $evaluated++;
            }
        });

    $this->info("Alertas evaluadas para {$evaluated} vuelos.");

    return 0;
})->purpose('Evaluate SKY VIP operational alerts without modifying demo structure')->everyFifteenMinutes();
