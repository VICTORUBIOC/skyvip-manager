<?php

test('critical screens keep mobile tablet and laptop responsive structure', function () {
    $flightBoard = file_get_contents(resource_path('views/filament/pages/flight-board.blade.php'));
    $quotesHub = file_get_contents(resource_path('views/filament/pages/quotes-hub.blade.php'));
    $flightDetail = file_get_contents(resource_path('views/filament/pages/flight-detail.blade.php'));
    $operationsDashboard = file_get_contents(resource_path('views/filament/pages/operations-dashboard.blade.php'));
    $managementDashboard = file_get_contents(resource_path('views/filament/pages/management-dashboard.blade.php'));
    $crewDashboard = file_get_contents(resource_path('views/filament/pages/crew-dashboard.blade.php'));
    $maintenanceDashboard = file_get_contents(resource_path('views/filament/pages/maintenance-dashboard.blade.php'));

    foreach ([$flightBoard, $quotesHub] as $tableLikeScreen) {
        expect($tableLikeScreen)->toContain('hidden grid-cols-6');
        expect($tableLikeScreen)->toContain('md:grid');
        expect($tableLikeScreen)->toContain('grid grid-cols-1');
        expect($tableLikeScreen)->toContain('md:grid-cols-6');
        expect($tableLikeScreen)->toContain('min-w-0 truncate');
        expect($tableLikeScreen)->toContain('wrap-anywhere');
    }

    expect($flightDetail)->toContain('md:grid-cols-4');
    expect($flightDetail)->toContain('lg:grid-cols-2');
    expect($flightDetail)->toContain('sm:grid-cols-2');
    expect($flightDetail)->toContain('sm:flex-row');
    expect($flightDetail)->toContain('min-w-0');

    foreach ([$operationsDashboard, $managementDashboard, $crewDashboard, $maintenanceDashboard] as $dashboard) {
        expect($dashboard)->toContain('sm:grid-cols-2');
        expect($dashboard)->toContain('xl:grid-cols');
        expect($dashboard)->toContain('min-w-0');
        expect($dashboard)->toContain('wrap-anywhere');
        expect($dashboard)->toContain('tabular-nums');
    }
});
