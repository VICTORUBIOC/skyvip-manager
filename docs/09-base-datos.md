# Base de datos

## Motor

MySQL.

## Base local

`skyvip`.

## Base de pruebas

La suite automatizada usa SQLite en memoria (`DB_DATABASE=:memory:`) definida en `phpunit.xml`, separada de `skyvip`.

## Tipos

- Dinero: `decimal`.
- Combustible: `decimal`.
- Horas, Hobbs y Flight: `decimal`.
- Estados: `string` con cast a enum PHP.
- Fechas: UTC cuando sea viable.

## Consistencia

- Claves foráneas para relaciones críticas.
- Índices para búsquedas operacionales.
- Restricciones para evitar estados imposibles.
- Sin cascadas que destruyan trazabilidad.

## Módulos esperados

- Catálogos y flota.
- Tarifas y cotizaciones.
- Vuelos y parámetros.
- Checklist.
- Estudiantes.
- Combustible.
- Mantenimiento.
- Finanzas operativas.
- Alertas.

## Seguridad

No versionar `.env`. No exponer secretos ni datos reales sensibles.
