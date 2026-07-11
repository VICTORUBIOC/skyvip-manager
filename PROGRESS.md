# Progreso SKY VIP MVP

## Estado

- Ultima tarea completada: STACK-002 - Instalar y configurar roles/permisos
- Tarea actual: Pendiente de iniciar STACK-003 - Configurar zona horaria, locale y entorno de pruebas separado
- Siguiente tarea: STACK-003 - Configurar zona horaria, locale y entorno de pruebas separado

## Plan actual

1. Publicar config y migraciones de Spatie. Hecho.
2. Agregar enums/base de nombres para roles y permisos. Hecho.
3. Configurar el modelo User para roles y acceso al panel. Hecho.
4. Crear seeder de roles, permisos y usuario demo Victor Rubio. Hecho.
5. Agregar policy base y pruebas de acceso. Hecho.
6. Ejecutar pruebas, Pint y build. Hecho.
7. Actualizar BACKLOG.md y commitear STACK-002. En curso.

## Pruebas ejecutadas

- `php artisan test` - 29 passed, 64 assertions.
- `./vendor/bin/pint --test` - passed.
- `npm run build` - passed.
- `php artisan test` - 34 passed, 81 assertions.
- `./vendor/bin/pint --test` - passed.
- `npm run build` - passed.
- `php artisan migrate` - permission tables migrated.
- `php artisan db:seed --class=RolesAndPermissionsSeeder --no-interaction` - roles, permissions and demo user seeded.

## Commits

- `70d005c` - `feat(stack): install filament panel`
- `0b40a80` - `feat(stack): configure roles and permissions`

## Bloqueos

- Repositorio tenia gobierno/documentos sin seguimiento antes de iniciar; no se revirtieron.
- `composer require` termino con error de script `boost:update` porque Boost no esta instalado/configurado, pero las dependencias quedaron resueltas y las puertas de calidad pasan.
