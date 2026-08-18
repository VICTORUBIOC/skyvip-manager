# Base de datos

## Motor

MySQL.

## Base local

`skyvip`.

## Base de pruebas

La suite automatizada usa MySQL en la base exclusiva `skyvip_testing`, definida en `phpunit.xml` y separada de `skyvip`. Las migraciones de prueba solo se aplican a esa base aislada.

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
Los costos unitarios de combustible y aeronave se configuran por matrícula en `fuel_unit_cost` y `aircraft_hourly_cost`, con cuatro decimales. Los costos derivados del vuelo conservan su snapshot en los movimientos y entradas financieras.

## Tarifas y cotizaciones

`DATA-003` crea las tablas:

- `tariff_versions`
- `aircraft_hourly_rates`
- `aircraft_route_estimates`
- `tariff_surcharges`
- `quotes`
- `quote_charges`
- `quote_status_history`

Las cotizaciones guardan estudiante opcional cuando aplica, campos separados para base, descuento, IVA/impuesto, recargos, total y `pricing_snapshot`. Esta tarea no define formulas tributarias, financieras ni de rentabilidad.
Los estados versionados para la demo son `draft`, `sent`, `dismissed` y `converted`; no existe `approved` como estado. El campo `approved_at` se conserva para trazabilidad historica y se llena al convertir, porque la conversion implica aprobacion.

`QUOTE-001` usa esos campos desde un resultado de pricing tipado. El snapshot guarda tarifa, tiempo, forma de pago, descuento, IVA, recargos y una marca provisional. Las formas de pago, fuente de minutos facturables e IVA inicial se configuran en `config/skyvip.php`.
`PRICING-EXCEL-001` agrega `tariff_payment_methods` para descuentos/ajustes por forma de pago versionados por tarifario, `tax_percentage` en `tariff_versions` y alcance opcional `aircraft_id`/`route_id` a `tariff_surcharges`. El seeder `TariffDataSeeder` consume `database/seeders/data/tarifario_skyvip.php` y es repetible mediante `updateOrCreate`.

`QUOTE-002` persiste cotizaciones y sus `quote_charges` desde Actions. Al editar un borrador, los cargos se reemplazan por el resultado recalculado para evitar totales y snapshots divergentes.

`QUOTE-003` usa `quote_status_history` como tabla singular explicita en el modelo `QuoteStatusHistory`. El historial conserva trazabilidad de transiciones y usuario que ejecuta el cambio.

`QUOTE-004` usa la restriccion unica `flights.quote_id` para reforzar que una cotizacion no cree mas de un vuelo. La conversion bloquea o consulta la cotizacion dentro de una transaccion, reusa el vuelo existente si ya fue convertido y mantiene `FlightStatusHistory` con tabla singular explicita `flight_status_history`.
`MANIFEST-001` agrega `quote_passengers` y `flight_passengers`. El segundo conserva un snapshot vinculado opcionalmente al pasajero origen de la cotización; ambas tablas restringen borrado para preservar trazabilidad.

## Vuelos y parámetros

`DATA-004` crea las tablas:

- `flights`
- `flight_status_history`
- `flight_parameters`

El vuelo queda como entidad central de la operacion. `flight_parameters` mantiene Hobbs y Flight en columnas separadas, tanto en contadores como en minutos derivados.

`FLIGHT-001` persiste vuelos desde Actions dedicadas y conserva las relaciones principales: cliente, estudiante opcional, aeronave, ruta, tipo de vuelo, piloto e instructor.

`FLIGHT-002` escribe historial de estado en `flight_status_history` mediante el modelo `FlightStatusHistory`, con casts a enum para `from_status` y `to_status`.

`FLIGHT-003` usa los indices existentes de `flights` por aeronave, piloto, instructor y salida programada para consultar solapamientos.

`CLOSE-001` actualiza `flights.actual_departure_at`, `flights.actual_arrival_at` y hace upsert de `flight_parameters` por vuelo. Los campos `flight_minutes` y `hobbs_minutes` no se calculan en esta tarea.

`CLOSE-002` agrega `flight_parameters.fuel_consumed` y calcula los derivados de parametros sin escribir movimientos de combustible. Los movimientos quedan para `FUEL-001` y `FUEL-002`.

## Checklist

`DATA-005` crea las tablas:

- `checklist_templates`
- `checklist_template_items`
- `flight_checklists`
- `flight_checklist_items`

Los checklists ejecutados guardan snapshots de nombre, fase, responsable, version, tipo de dato e items para preservar trazabilidad aunque cambie la plantilla.

`CHECK-001` crea `checklist_templates` y `checklist_template_items` desde una Action, manteniendo version, fase, tipo de vuelo, modelo de aeronave, responsable, orden, tipo de dato y marcas de requerido/critico.
`CHECK-002` crea `flight_checklists` y `flight_checklist_items` con snapshots para preservar trazabilidad. `flight_checklists.flight_id` es unico para impedir duplicados por reintentos.

## Módulos derivados

`DATA-006` crea las tablas:

- `student_programs`
- `student_enrollments`
- `student_flight_credits`
- `fuel_locations`
- `fuel_movements`
- `maintenance_rules`
- `maintenance_events`
- `flight_financial_entries`
- `alerts`

Los campos de mantenimiento y finanzas permiten datos demo/provisionales. Esta tarea no define frecuencias reales de mantenimiento, formulas de margen ni reglas tributarias.

`STUDENT-001` escribe `student_flight_credits` con restriccion unica por matricula y vuelo, y actualiza `student_enrollments.credited_flight_hours` de forma idempotente.

`FUEL-001` escribe `fuel_movements` como libro de movimientos autorizado. La tabla conserva ubicacion, aeronave opcional, vuelo opcional, tipo, cantidad, costo unitario demo, moneda y fecha del movimiento.
`FUEL-002` agrega `fuel_movements.source` para identificar movimientos derivados. La combinacion `flight_id` y `source` es unica para evitar duplicar consumo de combustible cuando el cierre operacional se reintenta.
Los refills usan `fuel_movements.unit_cost` y `fuel_movements.total_cost` como snapshot histórico del valor aplicado.

`MAINT-001` actualiza `aircraft.current_hobbs_hours` y `aircraft.current_flight_hours` desde `flight_parameters.hobbs_end` y `flight_parameters.flight_end`. No agrega una tabla de movimientos de contador en el MVP; la trazabilidad del valor aplicado permanece en los parametros del vuelo cerrado.
`MAINT-002` escribe o actualiza un evento abierto en `maintenance_events` por regla activa y aeronave. La idempotencia se mantiene en la Action buscando `maintenance_rule_id`, `aircraft_id` y estado `open`; no se agrega una restriccion nueva porque la tabla demo ya existe y puede recibir reglas reales despues.

`FIN-001` agrega `flight_financial_entries.source` y una restriccion unica por `flight_id`, `category` y `source`. Los costos directos derivados del cierre administrativo se reintentan sin duplicar combustible ni reserva demo de mantenimiento.
`FIN-002` reutiliza `flight_financial_entries` para ingreso demo desde cotizacion y margen directo provisional. La categoria `direct_margin` queda separada de `revenue`, `direct_cost` y `adjustment`.

`ALERT-001` agrega `alerts.source` como identificador unico de alertas derivadas. `ALERT-LIFECYCLE-001` agrega `type`, `fingerprint`, `detected_at`, `flight_checklist_id`, usuario de reconocimiento, usuario de resolucion y `resolution_notes`. Las alertas generadas usan `fingerprint` repetible para evitar duplicados y resolver condiciones cuando desaparecen.

## Datos demo

`DATA-007` agrega modelos, relaciones, factories principales y seeders ficticios. El seeder demo incluye:

- usuario demo Victor Rubio con roles/permisos iniciales;
- usuarios ficticios por rol para demostracion;
- aeronaves `HC-CAI` y `HC-COV`;
- pilotos/instructores ficticios;
- cliente, estudiante y programa demo;
- aeropuertos y rutas ficticias;
- tarifario provisional con snapshot demo;
- regla de mantenimiento demo sin frecuencia real;
- vuelos proximos, combustible, finanzas demo y alertas ficticias.

`DEMO-001` agrega el comando seguro `php artisan skyvip:demo:restore --force` para restaurar datos ficticios mediante seeders idempotentes. El comando no trunca tablas, no borra registros existentes y no recrea la base local.

## Seguridad

No versionar `.env`. No exponer secretos ni datos reales sensibles.
