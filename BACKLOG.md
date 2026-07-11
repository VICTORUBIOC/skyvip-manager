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
| STACK-002 | READY | STACK-001 | Instalar y configurar roles/permisos |
| STACK-003 | PENDING | STACK-002 | Configurar zona horaria, locale y entorno de pruebas separado |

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
| DATA-001 | PENDING | STACK-003 | Crear enums base |
| DATA-002 | PENDING | DATA-001 | Crear migraciones de catálogos y flota |
| DATA-003 | PENDING | DATA-002 | Crear migraciones de tarifas y cotizaciones |
| DATA-004 | PENDING | DATA-003 | Crear migraciones de vuelos y parámetros |
| DATA-005 | PENDING | DATA-004 | Crear migraciones de checklist |
| DATA-006 | PENDING | DATA-005 | Crear migraciones de estudiantes, combustible, mantenimiento, finanzas y alertas |
| DATA-007 | PENDING | DATA-006 | Crear modelos, relaciones, factories y seeders demo |
| UI-001 | PENDING | STACK-001 | Crear theme y tokens SKY VIP |
| UI-002 | PENDING | UI-001, STACK-002 | Crear shell, sidebar y navegación por rol |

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
| QUOTE-001 | PENDING | DATA-007, UI-002 | Implementar servicio de cálculo tarifario |
| QUOTE-002 | PENDING | QUOTE-001 | Implementar creación y edición |
| QUOTE-003 | PENDING | QUOTE-002 | Implementar estados, aprobación e historial |
| QUOTE-004 | PENDING | QUOTE-003 | Convertir cotización a vuelo |
| QUOTE-005 | PENDING | QUOTE-004 | Crear pantallas y pruebas de flujo |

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

- aprobada;
- no convertida;
- transacción;
- vuelo creado;
- historial;
- idempotencia.

---

## Ciclo 3 — Vuelos y agenda

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| FLIGHT-001 | PENDING | QUOTE-004 | Implementar creación y edición de vuelo |
| FLIGHT-002 | PENDING | FLIGHT-001 | Implementar estados e historial |
| FLIGHT-003 | PENDING | FLIGHT-002 | Implementar conflictos de aeronave, piloto e instructor |
| FLIGHT-004 | PENDING | FLIGHT-003 | Implementar agenda diaria/semanal |
| FLIGHT-005 | PENDING | FLIGHT-004 | Implementar detalle integral del vuelo |
| FLIGHT-006 | PENDING | FLIGHT-005 | Implementar permisos por rol |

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
| CHECK-001 | PENDING | FLIGHT-005 | Implementar plantillas |
| CHECK-002 | PENDING | CHECK-001 | Generar checklist por vuelo |
| CHECK-003 | PENDING | CHECK-002 | Implementar ejecución por etapas |
| CHECK-004 | PENDING | CHECK-003 | Implementar bloqueos críticos |
| CHECK-005 | PENDING | CHECK-004 | Implementar UI responsive y pruebas |

Para demo usar una plantilla ficticia resumida. No inventar parámetros técnicos reales.

---

## Ciclo 5 — Parámetros y cierre

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| CLOSE-001 | PENDING | CHECK-004 | Registrar parámetros reales |
| CLOSE-002 | PENDING | CLOSE-001 | Calcular Hobbs, Flight y consumo |
| CLOSE-003 | PENDING | CLOSE-002 | Implementar cierre operacional |
| CLOSE-004 | PENDING | CLOSE-003 | Implementar cierre administrativo |
| CLOSE-005 | PENDING | CLOSE-004 | Probar idempotencia y rollback |
| CLOSE-006 | PENDING | CLOSE-005 | Crear UI de confirmación y resumen |

---

## Ciclo 6 — Automatizaciones

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| STUDENT-001 | PENDING | CLOSE-003 | Acreditar horas de estudiante |
| FUEL-001 | PENDING | CLOSE-003 | Crear libro de combustible |
| FUEL-002 | PENDING | FUEL-001 | Vincular abastecimiento con vuelo |
| MAINT-001 | PENDING | CLOSE-003 | Actualizar contadores de aeronave |
| MAINT-002 | PENDING | MAINT-001 | Calcular próximos mantenimientos y bloqueos demo |
| FIN-001 | PENDING | CLOSE-004 | Registrar costos directos |
| FIN-002 | PENDING | FIN-001 | Calcular margen directo |
| ALERT-001 | PENDING | MAINT-002, FUEL-002 | Generar alertas operativas |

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
| DASH-001 | PENDING | FIN-002, ALERT-001, UI-002 | Dashboard Operaciones |
| DASH-002 | PENDING | DASH-001 | Dashboard Gerencia |
| DASH-003 | PENDING | STUDENT-001 | Dashboard Piloto/Instructor |
| DASH-004 | PENDING | MAINT-002 | Dashboard Mantenimiento |
| DASH-005 | PENDING | DASH-004 | Responsive y visualización final |

Dashboard de Operaciones obligatorio para la demo.

---

## Ciclo 8 — PWA, calidad y release

| ID | Estado | Dependencias | Tarea |
|---|---|---|---|
| PWA-001 | PENDING | DASH-005 | Manifest e instalación |
| QA-001 | PENDING | DASH-005 | Pruebas de flujo principal |
| QA-002 | PENDING | QA-001 | Revisión de permisos |
| QA-003 | PENDING | QA-002 | Revisión responsive |
| QA-004 | PENDING | QA-003 | Limpieza, Pint y build |
| DEMO-001 | PENDING | QA-004 | Preparar datos y guion de demo |
| REL-001 | PENDING | DEMO-001 | Ejecutar pruebas finales |
| REL-002 | PENDING | REL-001 | Crear commit de release |
| REL-003 | PENDING | REL-002 | Merge `codex/mvp-demo` a `main` |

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
