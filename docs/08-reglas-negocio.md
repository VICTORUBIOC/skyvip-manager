# Reglas de negocio

## Principios

- Todo vuelo es la fuente central de la operación.
- Un dato se registra una sola vez.
- Los efectos derivados se automatizan desde reglas explícitas.
- No inventar reglas aeronáuticas, tributarias, financieras ni de mantenimiento.

## Cotizaciones

- Deben guardar snapshot de tarifa, tiempo, descuento, IVA y recargos.
- Estados permitidos: `draft`, `sent`, `dismissed`, `converted`.
- No existe estado `approved`; convertir una cotización implica su aprobación.
- La aeronave se selecciona en la cotización porque define tarifa y tiempo estimado.
- El estudiante se selecciona en la cotización únicamente cuando el tipo de vuelo aplica a entrenamiento.
- Piloto, instructor y horarios del vuelo no se asignan en la cotización.
- Al convertir, la aeronave se hereda y no se vuelve a pedir.
- La fecha de la cotización es únicamente `created_at`; no se registra fecha ni hora programada del vuelo dentro de la cotización.
- La conversión debe ser transaccional e idempotente.

`QUOTE-001` agrega un servicio de pricing provisional en `app/Services/Pricing/QuotePricingService.php`.
El calculo usa tarifa horaria, estimado de ruta, tiempo facturable, descuento, recargos activos, forma de pago e IVA configurable.
La configuracion vive en `config/skyvip.php` y queda marcada como demo/provisional; no define reglas finales tributarias, financieras ni comerciales.
`PRICING-EXCEL-001` importa el tarifario local Seneca/Cessna 172 a datos versionados en base. Las formas de pago y sus descuentos se consultan desde `tariff_payment_methods` cuando existen; `config/skyvip.php` queda solo como respaldo provisional para tarifarios antiguos o pruebas sin metodos sembrados. El FBO detectado para `GYE-QUITO-GYE` queda registrado como recargo configurable inactivo hasta confirmar aplicacion e IVA.

`QUOTE-002` crea y edita cotizaciones desde Actions transaccionales en `app/Actions/Quotes`.
Las cotizaciones nuevas quedan en estado `draft`, la edicion recalcula snapshot/cargos y solo se permite mientras la cotizacion este en borrador.
Los cambios de estado e historial quedan para `QUOTE-003`.

`QUOTE-003` centraliza las transiciones en `ChangeQuoteStatus`.
Cada cambio escribe `quote_status_history` con estado origen, destino, usuario y notas.
Transiciones MVP permitidas por cambio de estado: `draft` a `sent` o `dismissed`; `sent` a `dismissed`. Los estados `dismissed` y `converted` son finales. `converted` solo se alcanza mediante la Action de conversion a vuelo.

`QUOTE-004` convierte cotizaciones en vuelos desde `ConvertQuoteToFlight`.
La conversion es transaccional e idempotente: si la cotizacion ya esta convertida, retorna el vuelo existente y no duplica registros.
La tarea crea el vuelo en estado `pending_assignment`, escribe historial inicial del vuelo y marca la cotizacion como `converted`.
Conflictos de agenda, piloto e instructor quedan para la gestion posterior del vuelo.

`QUOTE-005` expone el flujo de cotizaciones en Filament sin mover reglas a la presentacion. La pantalla invoca Actions para crear, enviar, desestimar, duplicar y convertir.
`QUOTE-ACTIONS-001` no cambia transiciones; solo restringe las acciones visibles por estado para no ofrecer operaciones invalidas. La conversion idempotente se conserva en la Action.
`QUOTE-WIZARD-UX-001` no modifica el calculo; solo muestra el snapshot previsto y bloquea avance visual cuando faltan campos esenciales.
El PDF comercial de cotizacion requiere cliente, tipo de vuelo, ruta con origen y destino, aeronave, al menos un pasajero, tiempo estimado, moneda, snapshot de tarifa y datos de facturacion; la generacion debe reportar los campos faltantes antes de renderizar el documento.

`MANIFEST-001` exige al menos un pasajero por cotización. Cada pasajero guarda tipo y número de documento (`cédula` o `pasaporte`) y nombres; la validación también se realiza en la Action de persistencia. Al convertir, cada vuelo creado recibe un snapshot del manifiesto de la cotización para conservar trazabilidad. El PDF comercial usa el snapshot de pasajeros del documento generado.

## Vuelos

- Controlar conflictos de aeronave, piloto e instructor.
- Registrar historial de estados.
- Vuelos cerrados no se eliminan.
- El detalle del vuelo es la pantalla operacional principal.

`FLIGHT-001` crea y edita vuelos programados desde Actions. La edicion se limita a vuelos `scheduled`.
Estados e historial formal quedan para `FLIGHT-002`; conflictos de aeronave, piloto e instructor quedan para `FLIGHT-003`.

`FLIGHT-002` centraliza transiciones operativas en `ChangeFlightStatus` y registra `flight_status_history`.
El flujo canonico vigente es `pending_assignment` -> `scheduled` -> `pre_flight` -> `authorized` -> `in_flight` -> `landed` -> `post_flight` -> `operationally_closed` -> `closed`.
La migracion incremental `2026_07_19_230000_align_flight_status_flow.php` usa estas equivalencias para datos existentes: `confirmed` -> `authorized` porque el tablero ya lo mostraba como Autorizado; `in_progress` -> `in_flight`; `completed` -> `post_flight`; `administratively_closed` -> `closed`.
`rescheduled` y `cancelled` quedan fuera del avance lineal y conservan trazabilidad cuando se usen.

`FLIGHT-003` valida solapamientos en `FlightConflictDetector` antes de crear o editar vuelos.
Se bloquean conflictos por aeronave, piloto e instructor en vuelos no cancelados ni administrativamente cerrados.

`FLIGHT-CORR-001` limita la cancelación a vuelos `pending_assignment`, antes de que se gestione programación, tripulación u operación. La cancelación cambia el estado del mismo vuelo a `cancelled`, conserva su historial y lo bloquea para cualquier avance posterior. Reprogramar no crea vuelos ni usa el estado `rescheduled`: actualiza solo la salida y llegada programadas del mismo vuelo `scheduled`, mediante el detector de conflictos vigente. Los registros históricos con estado `rescheduled` conservan compatibilidad para avanzar a pre-vuelo, pero no se generan nuevos con ese estado.

`FLIGHT-004` muestra agenda diaria/semanal sin introducir nuevas reglas de programacion. La consulta filtra por salida programada.

`FLIGHT-005` expone el detalle integral del vuelo como pantalla operacional principal. No calcula cierre, parametros ni derivados; solo presenta relaciones, programacion, tripulacion, checklist, parametros e historial disponible.

`FLIGHT-006` aplica visibilidad por rol en agenda y acceso directo al detalle. El filtro usa la asignacion del usuario a `pilots.user_id`.

## Cierre

El cierre de vuelo no puede duplicar:

- horas del estudiante;
- movimientos de combustible;
- contadores;
- costos;
- eventos de mantenimiento;
- alertas.

`CLOSE-003` cierra operacionalmente vuelos en `post_flight` desde `OperationallyCloseFlight`. Requiere parametros calculados y al menos un checklist generado. Todo item obligatorio debe estar completo y ningun item critico puede quedar pendiente o bloqueado. Registra `operationally_closed_at`, cambia estado a `operationally_closed` y escribe historial una sola vez.
`CLOSE-004` cierra administrativamente vuelos ya cerrados operacionalmente desde `AdministrativelyCloseFlight`. Registra `administratively_closed_at`, cambia estado a `closed` y escribe historial una sola vez.
`CLOSE-005` prueba que los cierres no dupliquen historial ni timestamps y que se reviertan si falla el historial de estado.
`CLOSE-006` expone cierre operacional y administrativo desde `FlightDetail` con confirmacion de usuario; la UI solo invoca Actions y muestra resumen de parametros, checklist e historial.

## Parámetros

Hobbs y Flight son contadores separados. Nunca se combinan en un único horómetro.
`CLOSE-001` registra parametros reales desde `RecordFlightParameters`: salida/llegada real, Hobbs, Flight, combustible antes/despues y notas. No calcula minutos ni consumo; esos derivados quedan para `CLOSE-002`.
`CLOSE-002` calcula `hobbs_minutes`, `flight_minutes` y `fuel_consumed` desde `CalculateFlightParameters`. El redondeo de minutos desde contadores decimales queda provisional y configurable en `config/skyvip.php`.

## Demo

Cuando una regla real falte, usar una configuración provisional claramente marcada y datos ficticios.

## Estudiantes

`STUDENT-001` acredita horas de estudiante al cierre operacional mediante `CreditStudentFlightHours`. Solo aplica a vuelos de entrenamiento con estudiante y matricula activa. La conversion de minutos `Flight` a horas queda provisional y configurable en `config/skyvip.php`.
`STUDENT-UX-001` permite crear y editar estudiantes y gestionar inscripciones existentes desde Filament. No agrega reglas academicas nuevas; las horas restantes se calculan solo cuando el programa tiene `target_flight_hours`.

## Combustible

`FUEL-001` registra movimientos del libro de combustible desde `RecordFuelMovement`. Esta tarea no calcula inventario final ni vincula consumo de vuelo; `FUEL-002` se encarga de relacionar el vuelo con el movimiento derivado.
`FUEL-002` emite automaticamente el consumo calculado del vuelo al cierre operacional mediante `IssueFuelForFlight`. La ubicacion de combustible se resuelve con la primera ubicacion activa como criterio demo provisional configurable; no representa una regla operacional definitiva. La emision es idempotente por vuelo y fuente derivada.

`FUEL-CORR-001` inicia cada refill con `aircraft.fuel_unit_cost` y guarda el costo unitario elegido junto con los galones y total del movimiento. Editar el refill no modifica la configuración de la aeronave. El consumo valida en backend que el combustible de llegada no supere el combustible de salida más los refills registrados, con un mensaje claro para operación.

## Mantenimiento

`MAINT-001` actualiza contadores actuales de aeronave al cierre operacional mediante `UpdateAircraftCountersFromFlight`. Usa los contadores finales registrados del vuelo como fuente y solo avanza valores; no suma deltas ni reduce contadores, para mantener idempotencia y separar Hobbs de Flight.
`MAINT-002` genera eventos abiertos desde `GenerateMaintenanceEventsForFlight` solo para reglas activas que ya tengan intervalos configurados. No crea frecuencias por defecto. Las reglas marcadas como bloqueantes generan un evento de bloqueo demo, sin desactivar automaticamente la aeronave.

## Finanzas

`FIN-001` registra costos directos al cierre administrativo mediante `RecordDirectFlightCosts`. Usa valores demo configurables para combustible y reserva de mantenimiento por hora Flight; no define costos reales ni rentabilidad final. Las entradas son idempotentes por vuelo, categoria y fuente.
`FIN-002` calcula margen directo provisional mediante `CalculateDirectFlightMargin` solo cuando existe ingreso de cotizacion. El calculo demo es ingreso menos costos directos registrados; no representa rentabilidad final, impuestos ni reglas contables definitivas.

## Alertas

`ALERT-001` genera alertas operativas al cierre operacional mediante `GenerateOperationalAlertsForFlight`. Las fuentes iniciales son consumo de combustible sobre umbral demo configurable y eventos de mantenimiento vinculados al vuelo.
`ALERT-LIFECYCLE-001` evalua condiciones existentes del vuelo con `EvaluateFlightAlertsAction`: checklist faltante, items criticos pendientes, piloto o instructor requerido faltante, aeronave inactiva, mantenimiento abierto y cierre administrativo pendiente. Las alertas se deduplican por `fingerprint`, pueden reconocerse, resolverse y reabrirse, y se resuelven automaticamente cuando la condicion deja de existir. No agrega umbrales nuevos.
`ALERT-UX-001` permite reconocer, resolver y reabrir alertas desde Filament. Resolver registra usuario, fecha y observacion; reabrir limpia reconocimiento y resolucion.

## Checklist

`CHECK-001` crea plantillas desde `CreateChecklistTemplate` con items ordenados. Las plantillas demo deben marcarse como ficticias y no contener parametros tecnicos reales. Las plantillas pueden asociarse a tipo de vuelo, modelo de aeronave y rol responsable.
`CHECK-002` genera checklists por vuelo desde `GenerateFlightChecklist`, copiando snapshots de plantilla e items. La generacion es idempotente por vuelo completo: si el vuelo ya tiene checklist, retorna el existente. Si no existe plantilla compatible, registra una alerta operacional deduplicada.
`CHECK-003` permite iniciar checklist y completar items. Al completar todos los items, el checklist pasa a `completed`.
`CHECK-004` bloquea el checklist completo cuando un item critico se marca como `blocked`.
`CHECK-005` expone la ejecucion tactil desde `FlightDetail`. Las acciones delegan en Actions y requieren el permiso granular `checklists.execute` junto con acceso al vuelo.

## Vocabulario base

`DATA-001` define enums iniciales para estados y categorias operativas. Estos enums son vocabulario tipado para evitar strings magicos; no definen por si solos transiciones, permisos, formulas ni reglas definitivas.
