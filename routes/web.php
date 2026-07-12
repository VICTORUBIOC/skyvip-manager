<?php

use App\Http\Controllers\RedirectToFilamentPanelController;
use Illuminate\Support\Facades\Route;

Route::get('/', RedirectToFilamentPanelController::class)->name('home');

Route::get('dashboard', RedirectToFilamentPanelController::class)->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'admin')->name('settings');
    Route::redirect('settings/profile', 'admin')->name('settings.profile');
    Route::redirect('settings/password', 'admin')->name('settings.password');
    Route::redirect('settings/appearance', 'admin')->name('settings.appearance');
});

require __DIR__.'/auth.php';
