<?php

use App\Http\Controllers\RedirectToFilamentPanelController;
use App\Http\Controllers\QuoteDocumentController;
use Illuminate\Support\Facades\Route;

Route::get('/', RedirectToFilamentPanelController::class)->name('home');

Route::get('dashboard', RedirectToFilamentPanelController::class)->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::get('operational-receipts/{type}/{record}', [\App\Http\Controllers\OperationalReceiptController::class, 'show'])
        ->whereIn('type', ['expense', 'collection', 'advance', 'load'])
        ->name('operational-receipts.show');
    Route::get('quotes/documents/{document}/view', [QuoteDocumentController::class, 'show'])->name('quotes.documents.show');
    Route::get('quotes/documents/{document}/download', [QuoteDocumentController::class, 'download'])->name('quotes.documents.download');
    Route::redirect('settings', 'admin')->name('settings');
    Route::redirect('settings/profile', 'admin')->name('settings.profile');
    Route::redirect('settings/password', 'admin')->name('settings.password');
    Route::redirect('settings/appearance', 'admin')->name('settings.appearance');
});

require __DIR__.'/auth.php';
