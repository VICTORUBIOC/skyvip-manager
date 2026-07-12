<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class RedirectToFilamentPanelController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        if (! auth()->check()) {
            return redirect()->route('filament.admin.auth.login');
        }

        return redirect()->route('filament.admin.pages.dashboard');
    }
}
