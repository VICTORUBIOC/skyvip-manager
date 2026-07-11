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

## Catálogos y flota

`DATA-002` crea las tablas:

- `aircraft_models`
- `aircraft`
- `pilots`
- `customers`
- `students`
- `airports`
- `routes`
- `flight_types`

Las relaciones iniciales usan borrado restringido para preservar trazabilidad. En `aircraft`, Hobbs y Flight se guardan como contadores decimales separados.

## Seguridad

No versionar `.env`. No exponer secretos ni datos reales sensibles.
