# KPIs

## Objetivo

Los KPIs del MVP deben apoyar decisiones operacionales y de demo, no sustituir contabilidad ni reportes certificados.

## Operaciones

- Vuelos hoy.
- Vuelos programados.
- Vuelos en operación.
- Vuelos completados.
- Alertas críticas abiertas.
- Disponibilidad de flota.

`DASH-001` implementa estos KPIs en `OperationsDashboard` y agrega listas compactas de vuelos del dia y alertas criticas abiertas para la demo operacional.

## Gerencia

- Ingresos operativos demo.
- Costos directos demo.
- Margen directo provisional.
- Utilización de aeronaves.
- Cumplimiento de programación.

`DASH-002` implementa estos KPIs desde `flight_financial_entries` y vuelos del dia. Utilizacion y cumplimiento son indicadores demo, no metricas certificadas.

## Piloto e instructor

- Próximos vuelos.
- Checklists pendientes.
- Horas registradas demo.
- Alertas asignadas.

`DASH-003` calcula estos indicadores desde vuelos donde el usuario esta asociado a `pilots.user_id` como piloto o instructor. Las horas demo salen de `flight_parameters.flight_minutes`.

## Mantenimiento

- Próximos eventos.
- Aeronaves bloqueadas.
- Alertas por severidad.
- Contadores demo.

`DASH-004` implementa estos indicadores desde `maintenance_events`, `alerts` y contadores actuales de aeronave. Los bloqueos siguen siendo demo y no desactivan aeronaves automaticamente.

## Restricción

No presentar fórmulas definitivas de rentabilidad, impuestos o mantenimiento sin reglas confirmadas.
