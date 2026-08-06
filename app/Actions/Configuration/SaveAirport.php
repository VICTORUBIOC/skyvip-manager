<?php

namespace App\Actions\Configuration;

use App\Models\Airport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class SaveAirport
{
    public function handle(User $actor, array $data, ?Airport $airport = null): Airport
    {
        Gate::forUser($actor)->authorize($airport instanceof Airport ? 'update' : 'create', $airport ?? Airport::class);
        $code = strtoupper(trim((string) $data['code']));
        if (preg_match('/^[A-Z0-9]{3,16}$/', $code) !== 1) { throw new InvalidArgumentException('El código debe tener entre 3 y 16 caracteres alfanuméricos en mayúsculas.'); }
        if (Airport::query()->where('code', $code)->when($airport, fn ($query) => $query->whereKeyNot($airport->id))->exists()) { throw new InvalidArgumentException('Ya existe un aeropuerto con ese código.'); }
        $name = trim((string) $data['name']); $city = filled($data['city'] ?? null) ? trim((string) $data['city']) : null;
        if ($name === '') { throw new InvalidArgumentException('El nombre del aeropuerto es obligatorio.'); }
        if (Airport::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->when($city, fn ($query) => $query->whereRaw('LOWER(city) = ?', [mb_strtolower($city)]))->when($airport, fn ($query) => $query->whereKeyNot($airport->id))->exists()) { throw new InvalidArgumentException('Ya existe un aeropuerto con el mismo nombre y ciudad.'); }
        return DB::transaction(function () use ($airport, $code, $name, $city, $data): Airport {
            $attributes = ['code' => $code, 'name' => $name, 'city' => $city, 'country' => filled($data['country'] ?? null) ? trim((string) $data['country']) : null, 'is_active' => (bool) $data['is_active'], 'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null];
            if ($airport instanceof Airport) { $airport->update($attributes); return $airport->refresh(); }
            return Airport::query()->create($attributes);
        });
    }
}
