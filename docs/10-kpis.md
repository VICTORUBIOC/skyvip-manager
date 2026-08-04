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

- Ingresos generados hoy.
- Costos operativos directos hoy.
- Margen directo provisional.
- Vuelos activos.

`DASH-REFINE-001` calcula Gerencia desde `ManagementDashboardQuery` y `RevenueCostTrendQuery`.
Ingresos y costos salen de `flight_financial_entries` vinculados a vuelos operados o cerrados en el dia visible. El margen directo mostrado es provisional: ingresos generados menos costos operativos directos registrados. El porcentaje de combustible se calcula solo sobre costos directos registrados y no representa rentabilidad final ni contabilidad certificada.

El grafico principal muestra ingresos, costos directos y margen de los ultimos 7 o 30 dias sin instalar librerias nuevas.

## Reporte operacional de vuelos

El reporte operacional usa el costo por galón y el costo por hora configurados en la aeronave del vuelo. Hobbs y Flight se muestran y calculan por separado; el costo de aeronave se aplica sobre los minutos Flight registrados. Los movimientos de combustible y las entradas financieras mantienen el valor aplicado al cerrar para conservar trazabilidad.

## Piloto e instructor

- Próximos vuelos.
- Checklists pendientes.
- Horas Hobbs del periodo para Piloto.
- Estudiantes activos y horas acreditadas del periodo para Instructor.
- Alertas asignadas.

`DASH-REFINE-001` calcula estos indicadores desde `PilotDashboardQuery`. Piloto e Instructor solo reciben vuelos donde el usuario esta asociado a `pilots.user_id` como piloto o instructor. Las horas Hobbs y acreditadas usan datos ya registrados, sin inventar reglas nuevas.

## Mantenimiento

- Aeronaves disponibles.
- Mantenimientos proximos.
- Mantenimientos vencidos.
- Novedades criticas abiertas.

`DASH-REFINE-001` implementa estos indicadores desde `MaintenanceDashboardQuery` y `FleetSummaryQuery`. Los eventos abiertos se muestran como datos existentes; no se crean frecuencias ni parametros de mantenimiento nuevos.

## Consultas compartidas

- `OperationsDashboardQuery`
- `ManagementDashboardQuery`
- `PilotDashboardQuery`
- `MaintenanceDashboardQuery`
- `FleetSummaryQuery`
- `RevenueCostTrendQuery`
- `DashboardListsQuery`

## Restricción

No presentar fórmulas definitivas de rentabilidad, impuestos o mantenimiento sin reglas confirmadas.
