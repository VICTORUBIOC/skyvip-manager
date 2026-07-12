<?php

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
