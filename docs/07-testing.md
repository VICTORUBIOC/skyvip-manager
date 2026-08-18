# Testing

## Puertas mínimas

Al finalizar cada tarea se ejecuta lo aplicable:

```bash
php artisan test
./vendor/bin/pint --test
npm run build
```

## Base de pruebas

No usar `skyvip` para pruebas destructivas. El entorno de pruebas debe conservar MySQL como motor real del proyecto y usar una base aislada antes de introducir migraciones o flujos que puedan modificar datos reales.

Configuracion actual:

- `APP_ENV=testing`.
- `DB_CONNECTION=mysql`.
- `DB_DATABASE=skyvip_testing`.
- Host, puerto y credenciales se heredan del entorno local, sin versionarlos ni mostrarlos.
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

`CLOSE-005` agrega cobertura especifica para idempotencia de cierre operacional/administrativo y rollback transaccional cuando falla la escritura de historial.

## Criterio

No eliminar pruebas para hacer pasar una tarea. No marcar pruebas como omitidas sin justificación documentada.
