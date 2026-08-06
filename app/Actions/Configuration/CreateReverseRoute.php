<?php

namespace App\Actions\Configuration;

use App\Models\Route;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class CreateReverseRoute
{
    public function __construct(private readonly SaveRoute $saveRoute) {}

    public function handle(User $actor, Route $route, array $data): Route
    {
        Gate::forUser($actor)->authorize('createReverse', $route);
        $existing = Route::query()->where('origin_airport_id', $route->destination_airport_id)->where('destination_airport_id', $route->origin_airport_id)->first();
        if ($existing instanceof Route) { throw new InvalidArgumentException('La ruta inversa ya existe.'); }
        return $this->saveRoute->handle($actor, ['origin_airport_id' => $route->destination_airport_id, 'destination_airport_id' => $route->origin_airport_id, 'name' => $data['name'], 'is_active' => $data['is_active'], 'notes' => $data['notes'] ?? null]);
    }
}
