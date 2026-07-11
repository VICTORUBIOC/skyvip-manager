# Progreso SKY VIP MVP

## Estado

- Ultima tarea completada: DATA-002 - Crear migraciones de catálogos y flota
- Tarea actual: Pendiente de iniciar DATA-003 - Crear migraciones de tarifas y cotizaciones
- Siguiente tarea: DATA-003 - Crear migraciones de tarifas y cotizaciones

## Plan actual

1. Crear migracion de `aircraft_models`, `aircraft`, `pilots`, `customers`, `students`, `airports`, `routes` y `flight_types`. Hecho.
2. Usar claves foraneas con borrado restringido para trazabilidad. Hecho.
3. Separar contadores Hobbs y Flight cuando aparezcan en flota. Hecho.
4. Agregar pruebas de esquema. Hecho.
5. Ejecutar pruebas, Pint y build. Hecho.
6. Actualizar BACKLOG.md y commitear DATA-002. En curso.

## Pruebas ejecutadas

- `php artisan test` - 29 passed, 64 assertions.
- `./vendor/bin/pint --test` - passed.
- `npm run build` - passed.
- `php artisan test` - 34 passed, 81 assertions.
- `./vendor/bin/pint --test` - passed.
- `npm run build` - passed.
- `php artisan migrate` - permission tables migrated.
- `php artisan db:seed --class=RolesAndPermissionsSeeder --no-interaction` - roles, permissions and demo user seeded.
- `php artisan test` - first STACK-003 attempt failed because local env overrode locale with `en`.
- `php artisan test` - 36 passed, 89 assertions.
- `./vendor/bin/pint --test` - passed.
- `npm run build` - passed.
- `php artisan test` - 42 passed, 95 assertions.
- `./vendor/bin/pint --test` - passed.
- `npm run build` - passed.
- `php artisan test` - first DATA-002 attempt failed because SQLite FK checks were not explicit in the test.
- `php artisan test` - 53 passed, 115 assertions.
- `./vendor/bin/pint --test` - passed.
- `npm run build` - passed.
- `php artisan migrate` - catalog and fleet tables migrated.

## Commits

- `70d005c` - `feat(stack): install filament panel`
- `01d09ef` - `feat(stack): configure roles and permissions`
- `a20ed3d` - `chore(stack): configure locale and testing database`
- `41cac60` - `feat(data): add base enums`
- Pendiente de crear commit de DATA-002.

## Bloqueos

- Repositorio tenia gobierno/documentos sin seguimiento antes de iniciar; no se revirtieron.
- `composer require` termino con error de script `boost:update` porque Boost no esta instalado/configurado, pero las dependencias quedaron resueltas y las puertas de calidad pasan.
