# Progreso SKY VIP MVP

## Estado

- Ultima tarea completada: DATA-004 - Crear migraciones de vuelos y parámetros
- Tarea actual: Pendiente de iniciar DATA-005 - Crear migraciones de checklist
- Siguiente tarea: DATA-005 - Crear migraciones de checklist

## Plan actual

1. Crear migracion de `flights`, `flight_status_history` y `flight_parameters`. Hecho.
2. Mantener vuelo como fuente central de la operacion. Hecho.
3. Separar Hobbs y Flight en parametros. Hecho.
4. Agregar pruebas de esquema y defaults. Hecho.
5. Ejecutar pruebas, Pint y build. Hecho.
6. Aplicar migracion local y commitear DATA-004. En curso.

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
- `php artisan test` - 61 passed, 140 assertions.
- `./vendor/bin/pint --test` - passed.
- `npm run build` - passed.
- `php artisan migrate` - failed on `DATA-003` because MySQL rejected an auto-generated unique index name longer than 64 chars.
- `php artisan migrate:status` - `2026_07_11_214000_create_tariff_and_quote_tables` remains Pending.
- `php artisan test` - 61 passed, 140 assertions.
- `./vendor/bin/pint --test` - passed.
- `npm run build` - passed.
- `php artisan migrate` - tariff and quote tables migrated after non-destructive idempotent repair.
- `php artisan migrate:status` - all migrations ran through `2026_07_11_214000_create_tariff_and_quote_tables`.
- `php artisan test` - 66 passed, 153 assertions.
- `./vendor/bin/pint --test` - passed.
- `npm run build` - passed.
- `php artisan migrate` - flight tables migrated.

## Commits

- `70d005c` - `feat(stack): install filament panel`
- `01d09ef` - `feat(stack): configure roles and permissions`
- `a20ed3d` - `chore(stack): configure locale and testing database`
- `41cac60` - `feat(data): add base enums`
- `0cd0975` - `feat(data): add catalog and fleet schema`
- `e79a9bc` - `feat(data): add tariff and quote schema`
- Pendiente de crear commit de DATA-004.

## Bloqueos

- Repositorio tenia gobierno/documentos sin seguimiento antes de iniciar; no se revirtieron.
- `composer require` termino con error de script `boost:update` porque Boost no esta instalado/configurado, pero las dependencias quedaron resueltas y las puertas de calidad pasan.
- DATA-003: el primer intento de `php artisan migrate` sobre `skyvip` fallo y dejo la migracion pendiente con tablas parciales creadas antes del error. Se reparo sin acciones destructivas haciendo la migracion idempotente y agregando el indice faltante.
