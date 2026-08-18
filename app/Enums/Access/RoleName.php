<?php

namespace App\Enums\Access;

enum RoleName: string
{
    case Administrator = 'Administrador';
    case Management = 'Gerencia';
    case Operations = 'Operaciones';
    case Commercial = 'Comercial';
    case Pilot = 'Piloto';
    case Maintenance = 'Mantenimiento';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $role): string => $role->value,
            self::cases(),
        );
    }
}
