# Laravel

## Base técnica

- Laravel 12.
- MySQL.
- Base local: `skyvip`.
- Testing con base separada.

## Convenciones

- Actions en `app/Actions`.
- Services por capacidad reutilizable.
- Enums en `app/Enums`.
- Value objects en `app/ValueObjects`.
- Policies para autorización.
- Jobs y Notifications cuando el proceso lo requiera.

## Fechas

- Zona visible: `America/Guayaquil`.
- Almacenamiento UTC cuando sea viable.

## Datos

- Moneda inicial: USD.
- Dinero en `decimal`.
- Horas, Hobbs, Flight y combustible en `decimal`.
- Estados como `string` con casts a enums PHP.

## Seguridad

Toda restricción debe existir en navegación, Policies, Actions, consultas, endpoints y acceso directo por URL.

## Migraciones

- Mantener claves foráneas, índices y restricciones.
- No usar cascadas que destruyan trazabilidad operacional.
- No ejecutar `migrate:fresh`, `db:wipe`, `DROP` o equivalentes sobre `skyvip` sin aprobación explícita.
