<?php

namespace App\Providers;

use App\Models\Flight;
use App\Models\FlightChecklist;
use App\Models\FuelMovement;
use App\Models\Quote;
use App\Models\User;
use App\Policies\FlightChecklistPolicy;
use App\Policies\FlightPolicy;
use App\Policies\FuelMovementPolicy;
use App\Policies\QuotePolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Flight::class, FlightPolicy::class);
        Gate::policy(FlightChecklist::class, FlightChecklistPolicy::class);
        Gate::policy(FuelMovement::class, FuelMovementPolicy::class);
        Gate::policy(Quote::class, QuotePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
    }
}
