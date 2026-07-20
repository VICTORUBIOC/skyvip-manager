<?php

use App\Enums\Access\RoleName;
use App\Enums\Alerts\AlertSeverity;
use App\Enums\Alerts\AlertSource;
use App\Enums\Alerts\AlertStatus;
use App\Filament\Pages\AlertsHub;
use App\Models\Alert;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

test('alerts hub renders filters and alert list', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Administrator->value);

    Alert::factory()->create([
        'severity' => AlertSeverity::Critical,
        'status' => AlertStatus::Open,
        'title' => 'Combustible bajo demo',
        'source' => AlertSource::FuelConsumption->value.':1',
    ]);

    $this->actingAs($user)
        ->get(AlertsHub::getUrl(panel: 'admin', isAbsolute: false))
        ->assertOk()
        ->assertSee('Alertas Operativas')
        ->assertSee('Combustible bajo demo')
        ->assertSee('Resolver');
});

test('alerts hub resolves and reopens alerts', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Administrator->value);
    $alert = Alert::factory()->create([
        'status' => AlertStatus::Open,
        'title' => 'Alerta gestionable demo',
    ]);

    Livewire::actingAs($user)
        ->test(AlertsHub::class)
        ->call('acknowledge', $alert->id)
        ->assertSee('Alerta gestionable demo');

    expect($alert->refresh()->status)->toBe(AlertStatus::Acknowledged);
    expect($alert->acknowledged_by_user_id)->toBe($user->id);

    Livewire::actingAs($user)
        ->test(AlertsHub::class)
        ->set('statusFilter', 'acknowledged')
        ->call('resolve', $alert->id)
        ->assertSee('Alerta gestionable demo');

    expect($alert->refresh()->status)->toBe(AlertStatus::Resolved);
    expect($alert->resolved_at)->not->toBeNull();

    Livewire::actingAs($user)
        ->test(AlertsHub::class)
        ->set('statusFilter', 'resolved')
        ->call('reopen', $alert->id)
        ->assertSee('Alerta gestionable demo');

    expect($alert->refresh()->status)->toBe(AlertStatus::Open);
    expect($alert->resolved_at)->toBeNull();
});
