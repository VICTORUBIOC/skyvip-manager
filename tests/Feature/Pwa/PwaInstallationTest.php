<?php

test('pwa manifest and install assets are present', function () {
    $manifestPath = public_path('manifest.webmanifest');
    $serviceWorkerPath = public_path('sw.js');
    $offlinePath = public_path('offline.html');

    expect($manifestPath)->toBeFile();
    expect($serviceWorkerPath)->toBeFile();
    expect($offlinePath)->toBeFile();
    expect(public_path('icons/skyvip-icon.svg'))->toBeFile();
    expect(public_path('icons/skyvip-maskable.svg'))->toBeFile();

    $manifest = json_decode(file_get_contents($manifestPath), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest['short_name'])->toBe('SKY VIP');
    expect($manifest['start_url'])->toBe('/admin');
    expect($manifest['display'])->toBe('standalone');
    expect($manifest['theme_color'])->toBe('#071115');
    expect($manifest['icons'])->toHaveCount(2);

    $serviceWorker = file_get_contents($serviceWorkerPath);

    expect($serviceWorker)->toContain('/offline.html');
    expect($serviceWorker)->toContain('request.mode === \'navigate\'');
    expect($serviceWorker)->toContain('/build/');
});

test('filament panel renders pwa metadata and service worker registration', function () {
    $panelProvider = file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));

    expect($panelProvider)->toContain('PanelsRenderHook::HEAD_END');
    expect($panelProvider)->toContain('PanelsRenderHook::BODY_END');

    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('manifest.webmanifest', false)
        ->assertSee('theme-color', false)
        ->assertSee("navigator.serviceWorker.register('/sw.js'", false);
});
