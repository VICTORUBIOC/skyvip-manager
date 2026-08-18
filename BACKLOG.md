# BACKLOG — SKY VIP MVP

## Reglas de estado

- `DONE`: completada y validada.
- `READY`: siguiente tarea ejecutable.
- `IN_PROGRESS`: tarea actual.
- `PENDING`: depende de otras tareas.
- `BLOCKED`: requiere decisión o intervención.
- `DEFERRED`: posterior a la demo.

El agente toma únicamente la primera tarea `READY` cuyas dependencias estén `DONE`.

---

## Estado actual

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| BASE-001 | DONE | — | Establecer baseline Laravel, MySQL, pruebas y build |
| GOV-001 | DONE | BASE-001 | Incorporar AGENTS.md, BACKLOG.md y `/docs` al repositorio |
| GIT-001 | DONE | GOV-001 | Crear rama `codex/mvp-demo` y commit de gobierno |
| STACK-001 | DONE | GIT-001 | Instalar Filament compatible con Laravel 12 |
| STACK-002 | DONE | STACK-001 | Instalar y configurar roles/permisos |
| STACK-003 | DONE | STACK-002 | Configurar zona horaria, locale y entorno de pruebas separado |

---

## Ciclo 0 — Gobierno, seguridad y diseño

### GOV-001 — Incorporar documentación

**Objetivo:** agregar los archivos de gobierno al repositorio.

**Criterios:**

- `AGENTS.md` existe.
- `BACKLOG.md` existe.
- Existen `docs/00` a `docs/11`.
- La referencia visual existe.
- Los links internos funcionan.
- No se modifican funcionalidades.

**Pruebas:**

- `git status`
- revisión de archivos

### GIT-001 — Rama de desarrollo

**Objetivo:** aislar el desarrollo de la demo.

**Criterios:**

- rama `codex/mvp-demo`;
- commit:
  `docs(project): add SKY VIP governance and MVP plan`;
- árbol limpio.

### STACK-001 — Filament

**Objetivo:** instalar Filament compatible con Laravel 12.

**Condición de red:** requiere aprobación.

**Criterios:**

- paquete instalado;
- panel accesible;
- build pasa;
- pruebas pasan;
- versión documentada.

### STACK-002 — Permisos

**Objetivo:** configurar permisos y roles.

**Roles:**

- Administrador.
- Gerencia.
- Operaciones.
- Piloto.
- Instructor.
- Mantenimiento.

**Criterios:**

- paquete y migraciones;
- seeder de roles;
- usuario demo Victor Rubio;
- Policies base;
- pruebas de acceso.

### STACK-003 — Configuración base

**Criterios:**

- timezone visible `America/Guayaquil`;
- locale español;
- testing DB separado;
- no usar `skyvip` para `migrate:fresh`;
- datos ficticios.

---

## Ciclo 1 — Modelo y datos demo

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| DATA-001 | DONE | STACK-003 | Crear enums base |
| DATA-002 | DONE | DATA-001 | Crear migraciones de catálogos y flota |
| DATA-003 | DONE | DATA-002 | Crear migraciones de tarifas y cotizaciones |
| DATA-004 | DONE | DATA-003 | Crear migraciones de vuelos y parámetros |
| DATA-005 | DONE | DATA-004 | Crear migraciones de checklist |
| DATA-006 | DONE | DATA-005 | Crear migraciones de estudiantes, combustible, mantenimiento, finanzas y alertas |
| DATA-007 | DONE | DATA-006 | Crear modelos, relaciones, factories y seeders demo |
| UI-001 | DONE | STACK-001 | Crear theme y tokens SKY VIP |
| UI-002 | DONE | UI-001, STACK-002 | Crear shell, sidebar y navegación por rol |

### DATA-001 — Enums

Incluir:

- estados de cotización;
- estados de vuelo;
- estados de checklist;
- tipos de movimiento de combustible;
- severidad de alerta;
- categorías financieras.

### DATA-002 — Catálogos y flota

Incluir:

- aircraft_models;
- aircraft;
- pilots;
- customers;
- students;
- airports;
- routes;
- flight_types.

### DATA-003 — Tarifas y cotizaciones

Incluir:

- tariff_versions;
- aircraft_hourly_rates;
- aircraft_route_estimates;
- tariff_surcharges;
- quotes;
- quote_charges;
- quote_status_history.

### DATA-004 — Vuelos

Incluir:

- flights;
- flight_status_history;
- flight_parameters.

### DATA-005 — Checklist

Incluir:

- checklist_templates;
- checklist_template_items;
- flight_checklists;
- flight_checklist_items.

### DATA-006 — Módulos derivados

Incluir:

- student_programs;
- student_enrollments;
- student_flight_credits;
- fuel_locations;
- fuel_movements;
- maintenance_rules;
- maintenance_events;
- flight_financial_entries;
- alerts.

### DATA-007 — Demo

Datos ficticios mínimos:

- Victor Rubio;
- roles;
- HC-CAI;
- HC-COV;
- pilotos e instructores;
- estudiantes;
- aeropuertos y rutas;
- tarifario;
- reglas demo de mantenimiento;
- vuelos próximos;
- alertas.

---

## Ciclo 2 — Cotizaciones

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| QUOTE-001 | DONE | DATA-007, UI-002 | Implementar servicio de cálculo tarifario |
| QUOTE-002 | DONE | QUOTE-001 | Implementar creación y edición |
| QUOTE-003 | DONE | QUOTE-002 | Implementar estados e historial |
| QUOTE-004 | DONE | QUOTE-003 | Convertir cotización a vuelo |
| QUOTE-005 | DONE | QUOTE-004 | Crear pantallas y pruebas de flujo |

### QUOTE-001 — Pricing

Debe cubrir:

- aeronave;
- ruta;
- tiempo;
- forma de pago;
- descuento;
- IVA;
- recargos;
- snapshot;
- pruebas.

### QUOTE-004 — Conversión

Reglas:

- convertir implica aprobación;
- no convertida;
- transacción;
- vuelo creado;
- historial;
- idempotencia.

---

## Ciclo 3 — Vuelos y agenda

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| FLIGHT-001 | DONE | QUOTE-004 | Implementar creación y edición de vuelo |
| FLIGHT-002 | DONE | FLIGHT-001 | Implementar estados e historial |
| FLIGHT-003 | DONE | FLIGHT-002 | Implementar conflictos de aeronave, piloto e instructor |
| FLIGHT-004 | DONE | FLIGHT-003 | Implementar agenda diaria/semanal |
| FLIGHT-005 | DONE | FLIGHT-004 | Implementar detalle integral del vuelo |
| FLIGHT-006 | DONE | FLIGHT-005 | Implementar permisos por rol |

Criterios críticos:

- no solapamientos;
- aeronave bloqueada;
- filtros;
- tarjetas móviles;
- acceso directo al detalle.

---

## Ciclo 4 — Checklist

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| CHECK-001 | DONE | FLIGHT-005 | Implementar plantillas |
| CHECK-002 | DONE | CHECK-001 | Generar checklist por vuelo |
| CHECK-003 | DONE | CHECK-002 | Implementar ejecución por etapas |
| CHECK-004 | DONE | CHECK-003 | Implementar bloqueos críticos |
| CHECK-005 | DONE | CHECK-004 | Implementar UI responsive y pruebas |

Para demo usar una plantilla ficticia resumida. No inventar parámetros técnicos reales.

---

## Ciclo 5 — Parámetros y cierre

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| CLOSE-001 | DONE | CHECK-004 | Registrar parámetros reales |
| CLOSE-002 | DONE | CLOSE-001 | Calcular Hobbs, Flight y consumo |
| CLOSE-003 | DONE | CLOSE-002 | Implementar cierre operacional |
| CLOSE-004 | DONE | CLOSE-003 | Implementar cierre administrativo |
| CLOSE-005 | DONE | CLOSE-004 | Probar idempotencia y rollback |
| CLOSE-006 | DONE | CLOSE-005 | Crear UI de confirmación y resumen |

---

## Ciclo 6 — Automatizaciones

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| STUDENT-001 | DONE | CLOSE-003 | Acreditar horas de estudiante |
| FUEL-001 | DONE | CLOSE-003 | Crear libro de combustible |
| FUEL-002 | DONE | FUEL-001 | Vincular abastecimiento con vuelo |
| MAINT-001 | DONE | CLOSE-003 | Actualizar contadores de aeronave |
| MAINT-002 | DONE | MAINT-001 | Calcular próximos mantenimientos y bloqueos demo |
| FIN-001 | DONE | CLOSE-004 | Registrar costos directos |
| FIN-002 | DONE | FIN-001 | Calcular margen directo |
| ALERT-001 | DONE | MAINT-002, FUEL-002 | Generar alertas operativas |

### Pendientes funcionales

No bloquear la demo; usar configuración claramente provisional y datos ficticios:

- contador exacto por mantenimiento;
- FBO e IVA;
- costo real de aeronave;
- tarifario escuela;
- reglas de reapertura.

---

## Ciclo 7 — Dashboards

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| DASH-001 | DONE | FIN-002, ALERT-001, UI-002 | Dashboard Operaciones |
| DASH-002 | DONE | DASH-001 | Dashboard Gerencia |
| DASH-003 | DONE | STUDENT-001 | Dashboard Piloto/Instructor |
| DASH-004 | DONE | MAINT-002 | Dashboard Mantenimiento |
| DASH-005 | DONE | DASH-004 | Responsive y visualización final |

Dashboard de Operaciones obligatorio para la demo.

---

## Ciclo 8 — PWA, calidad y release

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| PWA-001 | DONE | DASH-005 | Manifest e instalación |
| QA-001 | DONE | DASH-005 | Pruebas de flujo principal |
| QA-002 | DONE | QA-001 | Revisión de permisos |
| QA-003 | DONE | QA-002 | Revisión responsive |
| QA-004 | DONE | QA-003 | Limpieza, Pint y build |
| DEMO-001 | DONE | QA-004 | Preparar datos y guion de demo |
| REL-001 | DONE | DEMO-001 | Ejecutar pruebas finales |
| REL-002 | DONE | REL-001 | Crear commit de release |
| REL-003 | DEFERRED | REL-002 | Merge `codex/mvp-demo` a `main` |

---

## Ciclo 9 — Sprint correctivo navegación, UI y cotizaciones

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| NAV-001 | DONE | REL-002 | Hacer Filament la aplicación canónica y redirigir Starter Kit |
| QUOTE-LIFE-001 | DONE | NAV-001 | Alinear estados de cotización y reglas de conversión |
| QUOTE-UI-001 | DONE | QUOTE-LIFE-001 | Crear Wizard Filament de cotización y gestión inicial de vuelo |
| QUOTE-IDEMP-001 | DONE | QUOTE-UI-001 | Blindar conversión idempotente ante reintentos |
| LIGHT-001 | DONE | QUOTE-IDEMP-001 | Aplicar Light mode Filament global y revisión visual |
| DASH-REFINE-001 | DONE | LIGHT-001 | Rediseñar dashboard principal por rol en Light mode |
| STUDENT-UX-001 | DONE | DASH-REFINE-001 | Convertir Estudiantes en módulo gestionable |
| ALERT-UX-001 | DONE | DASH-REFINE-001 | Convertir Alertas en módulo gestionable |
| TOKEN-NAV-001 | DONE | DASH-REFINE-001 | Confirmar que no existe módulo Tokens funcional en MVP |
| QUOTE-ACTIONS-001 | DONE | QUOTE-IDEMP-001 | Corregir acciones visibles por estado de cotizacion |
| QUOTE-WIZARD-UX-001 | DONE | QUOTE-UI-001 | Mejorar resumen y avance guiado del wizard de cotizacion |
| FLIGHT-MANAGE-UX-001 | DONE | QUOTE-UI-001 | Mostrar resumen de cotizacion al gestionar vuelo convertido |
| PRICING-EXCEL-001 | DONE | QUOTE-WIZARD-UX-001 | Sembrar tarifario desde Excel SENECA/CESSNA |

---

## Ciclo 10 — Sprint funcional clientes, checklists y alertas

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| CUSTOMER-BILLING-001 | DONE | PRICING-EXCEL-001 | Separar clientes, estudiantes y perfiles de facturacion |
| CHECKLIST-AUTO-001 | DONE | CUSTOMER-BILLING-001 | Administrar plantillas y generar checklist automaticamente |
| ALERT-LIFECYCLE-001 | DONE | CHECKLIST-AUTO-001 | Completar ciclo de alertas operacionales |
| PLATFORM-COVERAGE-001 | DONE | ALERT-LIFECYCLE-001 | Cubrir clientes, checklists y alertas con pruebas finales |

---

## Ciclo 11 — Correcciones operacionales, manifiesto y combustible

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| FLIGHT-CORR-001 | DONE | PLATFORM-COVERAGE-001 | Restringir cancelación y reprogramar el mismo vuelo |
| MANIFEST-001 | DONE | FLIGHT-CORR-001 | Registrar y conservar manifiesto nominal en cotización y vuelo |
| FUEL-CORR-001 | DONE | MANIFEST-001 | Completar costos de refill y reporte de combustible |

### FLIGHT-CORR-001 — Cancelación y reprogramación

**Plan:** centralizar la cancelación antes de la gestión inicial y reutilizar la actualización del mismo vuelo con su detector de conflictos para reprogramar fecha y hora.

**Criterios:**

- Solo un vuelo `pending_assignment` puede cancelarse.
- La cancelación preserva el vuelo y su historial; no crea registros alternos.
- Un vuelo cancelado no puede continuar el flujo operativo ni gestionarse.
- Reprogramar modifica exclusivamente fecha y hora del mismo vuelo programado y conserva su estado.
- La reprogramación usa las validaciones vigentes de aeronave, piloto e instructor.
- Acciones, Policy y pruebas cubren acceso directo y UI.

### MANIFEST-001 — Manifiesto nominal

**Plan:** persistir pasajeros nominales con documento y nombres desde la cotización, copiarlos al vuelo al convertir y reutilizar esas relaciones en gestión y PDF.

**Criterios:**

- Cotizaciones y vuelos conservan pasajeros con documento de identidad y nombres.
- Una cotización requiere al menos un pasajero válido en validación de servidor.
- La conversión conserva el manifiesto en el mismo vuelo creado.
- El PDF comercial lista los pasajeros.

### FUEL-CORR-001 — Refill y reporte de combustible

**Plan:** inicializar el costo unitario del refill desde la aeronave, conservar su snapshot en el movimiento y completar las columnas del reporte existente sin consultas por fila.

**Criterios:**

- El refill inicia con el costo por galón configurado en la aeronave y conserva su snapshot editable.
- El total de refill se calcula como galones por costo unitario sin modificar la aeronave.
- La llegada no supera salida más refills en backend.
- El reporte existente muestra fecha, aeronave, galones, valores unitario y total, y vuelo relacionado sin N+1.

---

## Registro de implementación — Dashboard y formato horario

| ID | Estado | Módulos afectados | Resultado |
|---|---|---|---|
| DASH-PERIOD-HOUR-001 | DONE | Dashboard, cotizaciones y detalle de vuelo | Actualización automática de período, rangos reales de fecha y normalización horaria a 24 horas. |
| DASH-FLIGHT-VARIATION-001 | DONE | Dashboard Gerencia y consultas de variación | Filtro reactivo de variación por vuelo mediante aeronave. |
| DASH-FLIGHT-VARIATION-DETAIL-001 | DONE | Dashboard Gerencia y consulta de costos operativos | Detalle reactivo del vuelo al seleccionar un punto de variación. |
| HISTORICAL-FLIGHTS-2026-001 | DONE | Seeder de vuelos históricos, cotizaciones, manifiestos, combustible y reportes operacionales | Seeder independiente de 30 vuelos cerrados de junio a agosto de 2026, con distribución round-robin y costos obtenidos de la configuración vigente de la aeronave. |

**Funcionalidad implementada:** al elegir día, semana o mes, el dashboard actualiza el período con la acción reactiva existente; se eliminó el botón manual. El selector muestra el rango real y ya no presenta semanas como `Semana N`.

**Archivos o módulos afectados:** `DashboardPeriod`, partial compartido de dashboard y campos de fecha/hora de gestión de vuelo. Las visualizaciones del cotizador ya estaban en formato `H:i` y no requerían cambio funcional.

**Limitaciones o pendientes reales:** ninguno identificado durante la inspección. No se ejecutaron suites automatizadas por instrucción expresa.

**Variación por vuelo:** se añadieron botones `Todos` y uno por cada matrícula disponible. La selección filtra los registros ya obtenidos para el período y conserva la fórmula de variación vigente.

**Detalle de variación por vuelo:** cada punto identifica su vuelo y muestra bajo la gráfica fecha, horas, piloto, ruta y costos. La selección se limpia al cambiar el período o la aeronave.

**Vuelos históricos 2026:** se agregó `HistoricalFlights2026Seeder`, no incluido en `DatabaseSeeder`. Resuelve en ejecución aeronaves, pilotos, clientes, tipos, rutas y ubicación de combustible existentes; conserva los contadores maestros, crea manifiestos válidos y registra consumo (sin refills) con el costo unitario configurado por aeronave. La variación conserva visibles los vuelos cuyo costo operativo maestro sea cero y presenta la ruta fuente cuando no existe una ruta maestra equivalente. `HistoricalFlights2026FinancialSeeder` completa las cotizaciones convertidas, tasas, cobros simulados y cartera mediante la referencia histórica, sin crear vuelos adicionales; para los vuelos de junio que requieren tarifario enlaza una ruta maestra existente por destino o por estimación de duración compatible con la aeronave. Genera para estos registros desviaciones pseudoaleatorias reproducibles entre −3% y +3%, marcadas dentro del margen, y el costo real incorpora el consumo de combustible registrado. No se ejecutaron el seeder ni suites automatizadas por instrucción expresa.

### NAV-001 — Filament canónico

**Criterios:**

- `/admin` es el panel principal.
- `/`, `/dashboard`, `/login` y `/register` no muestran la experiencia visible del Laravel Starter Kit.
- Login y recuperación de contraseña siguen funcionando.
- Pruebas de redirección pasan.

### QUOTE-LIFE-001 — Ciclo de cotizaciones

**Criterios:**

- Estados: `draft`, `sent`, `dismissed`, `converted`.
- No existe estado `approved`.
- Convertir implica aprobación y registra trazabilidad.
- Desestimar requiere motivo.
- Duplicar crea un borrador sin vínculos de la original.

### QUOTE-UI-001 — Wizard y gestión inicial

**Criterios:**

- Listado Filament con buscador, filtros, indicadores y tabla responsive.
- Nueva cotización en pantalla completa con Wizard de cuatro etapas.
- La cotización solicita aeronave, pero no piloto, instructor ni horarios.
- La gestión del vuelo heredado solicita tripulación y horarios.

### QUOTE-IDEMP-001 — Conversión segura

**Criterios:**

- No se reproduce `Duplicate entry for key flights_quote_id_unique`.
- Doble clic, doble envío Livewire y reintentos retornan el vuelo existente.
- La restricción única en base se conserva.

### LIGHT-001 — Tema claro global

**Criterios:**

- Light mode predeterminado y sin selector dark durante la demo.
- Componentes nativos de Filament para formularios, tablas, acciones, modales, badges y notificaciones.
- Responsive en pantallas críticas.

### DASH-REFINE-001 — Dashboard principal por rol

**Criterios:**

- Cuatro KPIs por rol, sin tarjetas extra.
- Gerencia muestra ingresos generados hoy, costos directos hoy, margen directo hoy y vuelos activos.
- Grafico de ingresos, costos y margen con selector de 7/30 dias.
- Proximos vuelos, alertas criticas y resumen de flota en estructura responsive.
- Consultas y calculos en clases especificas de `app/Services/Dashboard`.
- Estados y badges en espanol.
- Sin textos `DEMO` en titulos de KPI.
- Pruebas de calculo, flota, rol y acceso restringido.

### STUDENT-UX-001 — Estudiantes gestionable

**Criterios:**

- Listado con búsqueda y filtro de estado.
- Acción primaria `Nuevo estudiante`.
- Ver y editar estudiantes.
- Gestionar inscripción/programa desde el detalle.
- Mostrar horas contratadas, voladas y restantes cuando existan.
- Empty state útil.

### ALERT-UX-001 — Alertas gestionable

**Criterios:**

- Listado con filtros por severidad, estado, tipo y fecha.
- Ver detalle de alerta.
- Resolver y reabrir alertas.
- Navegar al vuelo relacionado cuando exista.
- Empty state útil.

### TOKEN-NAV-001 — Tokens

**Criterios:**

- No existe pantalla funcional de Tokens en el MVP.
- No se agrega navegación ambigua.
- Tokens se mantiene como concepto de diseño y autenticación, no como módulo operativo.

### QUOTE-ACTIONS-001 — Acciones por estado

**Criterios:**

- Borrador: ver, editar, duplicar, enviar, desestimar, convertir.
- Enviada: ver, duplicar, desestimar, convertir.
- Desestimada: ver, duplicar.
- Convertida: ver, duplicar, gestionar vuelo.
- No mostrar convertir en cotizaciones convertidas.

### QUOTE-WIZARD-UX-001 — Wizard

**Criterios:**

- Resumen visible de cliente, tipo, ruta, aeronave, horas, base, IVA, recargos y total.
- Avance deshabilitado cuando faltan campos esenciales.
- Validaciones y etiquetas comprensibles.

### FLIGHT-MANAGE-UX-001 — Gestionar vuelo convertido

**Criterios:**

- Detalle de vuelo muestra resumen de cotizacion convertida.
- Aeronave heredada queda visible.
- Gestion inicial mantiene asignacion de piloto, instructor, horarios y notas.

### PRICING-EXCEL-001 — Tarifario desde Excel

**Criterios:**

- Procesa las hojas `PIPER SENECA` y `CESSNA 172` desde el Excel local en `storage/app/imports`.
- Normaliza datos repetibles en `database/seeders/data/tarifario_skyvip.php`.
- Siembra 2 aeronaves, 21 rutas, 30 estimaciones aeronave-ruta, 2 tarifas horarias, 3 formas de pago y el recargo FBO detectado.
- El cotizador consulta formas de pago, descuentos, tarifas, tiempos y recargos desde base.
- Las cotizaciones conservan snapshot de tarifa, tiempo, forma de pago, descuento, IVA y recargos.
- El FBO queda inactivo/provisional hasta confirmar aplicacion e IVA.
- Pruebas comparan casos Seneca/Cessna contra importes del Excel.

---

## Definition of Done global

Cada tarea debe:

- cumplir criterios;
- incluir pruebas cuando aplica;
- pasar `php artisan test`;
- pasar `./vendor/bin/pint --test`;
- pasar `npm run build` cuando toca UI;
- actualizar documentación;
- actualizar este backlog;
- crear commit;
- no exponer secretos;
- no dejar errores conocidos.
