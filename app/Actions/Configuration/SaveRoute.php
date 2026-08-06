<?php

namespace App\Actions\Configuration;

use App\Models\Route;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class SaveRoute
{
    public function handle(User $actor, array $data, ?Route $route = null): Route
    {
        Gate::forUser($actor)->authorize($route instanceof Route ? 'update' : 'create', $route ?? Route::class);
        $origin = (int) $data['origin_airport_id']; $destination = (int) $data['destination_airport_id'];
        if ($origin === $destination) { throw new InvalidArgumentException('El origen y el destino deben ser diferentes.'); }
        if (Route::query()->where('origin_airport_id', $origin)->where('destination_airport_id', $destination)->when($route, fn ($query) => $query->whereKeyNot($route->id))->exists()) { throw new InvalidArgumentException('Ya existe una ruta activa o histórica para esta combinación origen → destino.'); }
        if (! trim((string) $data['name'])) { throw new InvalidArgumentException('El nombre visible de la ruta es obligatorio.'); }
        return DB::transaction(function () use ($route, $data, $origin, $destination): Route {
            $attributes = ['origin_airport_id' => $origin, 'destination_airport_id' => $destination, 'name' => trim((string) $data['name']), 'is_active' => (bool) $data['is_active'], 'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null];
            if ($route instanceof Route) { $route->update($attributes); return $route->refresh()->load(['originAirport', 'destinationAirport']); }
            return Route::query()->create($attributes)->load(['originAirport', 'destinationAirport']);
        });
    }
}
