<?php

test('admin panel theme source is registered and defines sky vip tokens', function () {
    $theme = file_get_contents(resource_path('css/filament/admin/theme.css'));
    $viteConfig = file_get_contents(base_path('vite.config.js'));
    $panelProvider = file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));

    expect($theme)->toContain('--skyvip-bg');
    expect($theme)->toContain('--skyvip-surface');
    expect($theme)->toContain('--skyvip-primary');
    expect($theme)->toContain('--skyvip-success');
    expect($theme)->toContain('--skyvip-warning');
    expect($theme)->toContain('--skyvip-danger');
    expect($viteConfig)->toContain('resources/css/filament/admin/theme.css');
    expect($panelProvider)->toContain("->viteTheme('resources/css/filament/admin/theme.css')");
    expect($panelProvider)->toContain('->darkMode(false)');
});
