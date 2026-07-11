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
- La configuracion versionada fija `America/Guayaquil`.
- Locale versionado: `es`; Faker: `es_ES`.

## Datos

- Moneda inicial: USD.
- Dinero en `decimal`.
- Horas, Hobbs, Flight y combustible en `decimal`.
- Estados como `string` con casts a enums PHP.

## Seguridad

Toda restricción debe existir en navegación, Policies, Actions, consultas, endpoints y acceso directo por URL.

## Permisos iniciales

`STACK-002` configura `spatie/laravel-permission` con roles y permisos base.

Roles:

- Administrador.
- Gerencia.
- Operaciones.
- Piloto.
- Instructor.
- Mantenimiento.

Permisos base:

- `admin.panel.access`
- `operations.view`
- `flights.view`
- `quotes.view`
- `students.view`
- `maintenance.view`
- `alerts.view`
- `users.view`
- `users.create`
- `users.update`
- `users.delete`

El acceso al panel Filament requiere `admin.panel.access`. El usuario demo ficticio es `Victor Rubio` con correo `victor.rubio@skyvip.test` y rol `Administrador`.

## Migraciones

- Mantener claves foráneas, índices y restricciones.
- No usar cascadas que destruyan trazabilidad operacional.
- No ejecutar `migrate:fresh`, `db:wipe`, `DROP` o equivalentes sobre `skyvip` sin aprobación explícita.
- Las pruebas usan SQLite en memoria desde `phpunit.xml`, separado de la base local `skyvip`.
