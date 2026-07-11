# Testing

## Puertas mínimas

Al finalizar cada tarea se ejecuta lo aplicable:

```bash
php artisan test
./vendor/bin/pint --test
npm run build
```

## Base de pruebas

No usar `skyvip` para pruebas destructivas. El entorno de pruebas debe estar separado antes de introducir migraciones o flujos que puedan modificar datos reales.

Configuracion actual:

- `APP_ENV=testing`.
- `DB_CONNECTION=sqlite`.
- `DB_DATABASE=:memory:`.
- La suite no usa la base local `skyvip`.

## Cobertura crítica

- Estados y transiciones.
- Conflictos de aeronave, piloto e instructor.
- Conversión de cotización.
- Cálculo tarifario.
- Hobbs y Flight.
- Combustible.
- Cierre operacional y administrativo.
- Acreditación de estudiantes.
- Mantenimiento.
- Margen directo.
- Permisos.
- Idempotencia.

## Criterio

No eliminar pruebas para hacer pasar una tarea. No marcar pruebas como omitidas sin justificación documentada.
