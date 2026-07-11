# Progreso SKY VIP MVP

## Estado

- Ultima tarea completada: STACK-003 - Configurar zona horaria, locale y entorno de pruebas separado
- Tarea actual: Pendiente de iniciar DATA-001 - Crear enums base
- Siguiente tarea: DATA-001 - Crear enums base

## Plan actual

1. Configurar timezone visible `America/Guayaquil`. Hecho.
2. Configurar locale/fallback/faker en español. Hecho.
3. Separar la base de datos de testing de `skyvip`. Hecho.
4. Agregar pruebas de configuracion. Hecho.
5. Ejecutar pruebas, Pint y build. Hecho.
6. Actualizar BACKLOG.md y commitear STACK-003. En curso.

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

## Commits

- `70d005c` - `feat(stack): install filament panel`
- `01d09ef` - `feat(stack): configure roles and permissions`
- Pendiente de crear commit de STACK-003.

## Bloqueos

- Repositorio tenia gobierno/documentos sin seguimiento antes de iniciar; no se revirtieron.
- `composer require` termino con error de script `boost:update` porque Boost no esta instalado/configurado, pero las dependencias quedaron resueltas y las puertas de calidad pasan.
