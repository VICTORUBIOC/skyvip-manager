# AGENTS.md — SKY VIP

## 1. Misión

Construir el MVP interno de SKY VIP como una plataforma web operacional aeronáutica, responsive, mobile-first y preparada para PWA.

Principio rector:

> Rápido en interfaz, serio en arquitectura.

El código, `BACKLOG.md`, las pruebas y los documentos de `/docs` son la fuente de verdad. No dependas de conversaciones externas.

---

## 2. Contexto técnico actual

- Proyecto nuevo sobre Laravel 12.
- Base de datos: MySQL.
- Base local: `skyvip`.
- Filament es la interfaz principal y única de la aplicación autenticada.
- Un solo agente trabaja en el repositorio.
- El agente puede modificar todo el repositorio, ejecutar comandos, migraciones, pruebas, commits y merges.
- El acceso a internet está restringido.
- El archivo `.env` está disponible, pero nunca debe mostrarse, copiarse a respuestas ni versionarse.

---

## 3. Orden obligatorio de lectura

Antes de editar código:

1. Lee este archivo.
2. Lee `BACKLOG.md`.
3. Lee los documentos relacionados con la tarea:
   - `docs/00-principios.md`
   - `docs/01-producto.md`
   - `docs/02-arquitectura.md`
   - `docs/03-ui.md`
   - `docs/04-clean-code.md`
   - `docs/05-laravel.md`
   - `docs/06-filament.md`
   - `docs/07-testing.md`
   - `docs/08-reglas-negocio.md`
   - `docs/09-base-datos.md`
   - `docs/10-kpis.md`
   - `docs/11-roadmap.md`
4. Inspecciona el estado real del repositorio.
5. Trabaja únicamente sobre la primera tarea `READY` cuyas dependencias estén completas.

---

## 4. Loop de ejecución

Para cada tarea:

1. Cambia su estado de `READY` a `IN_PROGRESS`.
2. Escribe un plan breve de implementación.
3. Implementa únicamente el alcance de la tarea.
4. Ejecuta sus verificaciones y pruebas.
5. Revisa:
   - duplicación;
   - responsabilidades;
   - seguridad;
   - permisos;
   - migraciones;
   - responsive;
   - regresiones.
6. Actualiza la documentación afectada.
7. Cambia la tarea a `DONE` únicamente si cumple la definición de terminado.
8. Crea un commit pequeño y descriptivo.
9. Promueve a `READY` la siguiente tarea desbloqueada.
10. Continúa con la siguiente tarea mientras no exista una condición de parada.

No acumules varias tareas en un solo commit.

---

## 5. Condiciones de parada

Detente y reporta claramente cuando ocurra cualquiera de estas situaciones:

- Falta una regla de negocio, aeronáutica, tributaria o financiera.
- Una decisión contradice `/docs`.
- Una prueba sigue fallando después de tres intentos razonables.
- Se requiere un comando destructivo sobre la base `skyvip`.
- Se necesita internet para instalar o actualizar dependencias.
- Se detectan credenciales, datos reales sensibles o secretos en riesgo.
- La tarea exige ampliar el alcance sin estar registrado en el backlog.
- Se necesita migrar o borrar información existente de forma irreversible.
- Se requiere merge a `main` y la tarea de liberación aún no está habilitada.

Cuando se necesite internet, explica antes:

1. paquete o recurso;
2. razón;
3. comando exacto;
4. archivos esperados;
5. riesgo o alternativa.

---

## 6. Reglas no negociables

- No inventes parámetros aeronáuticos.
- No inventes frecuencias de mantenimiento.
- No inventes fórmulas definitivas de rentabilidad.
- No inventes impuestos, recargos ni reglas de facturación.
- Usa datos ficticios en seeders y pruebas.
- Todo vuelo debe ser la fuente central de la operación.
- Un dato se registra una sola vez y sus efectos derivados se automatizan.
- Separa Hobbs y Flight; nunca los combines en un único horómetro.
- No dupliques fórmulas, reglas de transición ni validaciones.
- No pongas lógica de negocio en widgets, Resources, Pages, componentes Livewire o controladores.
- No crees clases genéricas como `GeneralService`, `HelperService` o `ManagerService`.
- No uses `float` para dinero, combustible, horas o contadores.
- No uses strings mágicos para estados.
- No elimines pruebas para hacer pasar una tarea.
- No ocultes errores ni marques pruebas como omitidas sin justificación.
- No expongas `.env`.
- No hagas `migrate:fresh`, `db:wipe`, `DROP`, `reset --hard`, `clean -fd` o equivalentes sin aprobación explícita.
- No agregues dependencias sin una tarea y justificación.
- No hagas merge a `main` hasta que la tarea de liberación lo permita.

---

## 7. Arquitectura obligatoria

Arquitectura: monolito modular Laravel.

### Presentación

- Filament Resources.
- Filament Pages.
- Widgets.
- Componentes Livewire.
- Controladores cuando sean necesarios.
- Form Requests o validación de formularios.

Responsabilidad: recibir datos, autorizar, invocar un caso de uso y presentar resultados.

### Aplicación

Casos de uso en Actions:

- `app/Actions/Quotes`
- `app/Actions/Flights`
- `app/Actions/Checklists`
- `app/Actions/Fuel`
- `app/Actions/Students`
- `app/Actions/Maintenance`
- `app/Actions/Finance`

Una Action debe representar una operación concreta.

### Dominio y servicios

Servicios reutilizables y reglas complejas:

- `app/Services/Scheduling`
- `app/Services/Pricing`
- `app/Services/Maintenance`
- `app/Services/Finance`
- `app/Services/Alerts`

Enums y objetos de valor:

- `app/Enums`
- `app/ValueObjects` cuando exista valor real.

### Infraestructura

- Eloquent.
- MySQL.
- Jobs.
- Notifications.
- Filesystem.
- Integraciones futuras.

No crear Repository Pattern por defecto. Eloquent puede utilizarse dentro de Actions y consultas especializadas. Introduce repositorios solo cuando exista una necesidad concreta y documentada.

---

## 8. Responsabilidades

### Controladores, Pages, Resources y Livewire

Deben:

- validar formato;
- autorizar;
- invocar Actions;
- presentar respuesta.

No deben:

- calcular tarifas;
- calcular margen;
- cerrar vuelos;
- actualizar varias tablas;
- validar solapamientos complejos;
- generar mantenimiento;
- acreditar horas de estudiantes.

### Actions

- Una operación del negocio por clase.
- Nombre verbal y específico.
- Transacciones cuando coordinen múltiples escrituras.
- Idempotencia en cierres y procesos reintentables.

### Services

- Una capacidad reutilizable.
- Sin estado mutable innecesario.
- Sin convertirse en una clase gigante.

### Models

Pueden contener:

- relaciones;
- casts;
- scopes;
- métodos pequeños de estado;
- invariantes simples.

No deben ejecutar procesos de negocio completos.

---

## 9. Datos y consistencia

- Zona horaria visible: `America/Guayaquil`.
- Almacenamiento de fechas: UTC cuando sea viable.
- Moneda inicial: USD.
- Dinero: `decimal`, nunca `float`.
- Horas, Hobbs, Flight y combustible: `decimal`.
- Estados: columnas string con casts a enums PHP.
- Mantén claves foráneas, índices y restricciones.
- No uses cascadas que destruyan trazabilidad operacional.
- Vuelos cerrados no se eliminan.
- Las cotizaciones deben guardar snapshot de tarifa, tiempo, descuento, IVA y recargos.
- Estados de cotización permitidos: `draft`, `sent`, `dismissed`, `converted`.
- No existe estado `approved`; convertir una cotización implica su aprobación.
- La aeronave se selecciona en la cotización porque define tarifa y tiempo estimado.
- Piloto, instructor y horarios del vuelo se asignan después de convertir, no en la cotización.
- La fecha de cotización es `created_at`; no se registra fecha ni hora programada del vuelo en la cotización.
- El cierre de un vuelo no puede duplicar:
  - horas del estudiante;
  - movimientos de combustible;
  - contadores;
  - costos;
  - eventos de mantenimiento;
  - alertas.

---

## 10. Seguridad y permisos

Ocultar elementos del menú no es seguridad.

Cada restricción debe existir en:

- navegación;
- Policies;
- acciones;
- consultas;
- endpoints;
- acceso directo por URL.

Roles iniciales:

- Administrador.
- Gerencia.
- Operaciones / Despacho.
- Piloto.
- Instructor.
- Mantenimiento.

Usa permisos granulares. No autorices solamente por nombre del rol dentro de las vistas.

---

## 11. UI y responsive

- Light mode principal y obligatorio para la demo.
- Mobile-first.
- Línea gráfica limpia, profesional y consistente con componentes nativos de Filament.
- No usar la apariencia oscura aeronáutica anterior.
- Sidebar y dashboard dependen del rol.
- Barra superior simple: marca, título, alertas, sincronización y usuario.
- No mostrar ubicación, fecha, hora ni zona horaria en la barra superior.
- En móvil usar navegación inferior y menú “Más”.
- La pantalla principal de la operación es el detalle del vuelo.
- Las pantallas críticas no deben parecer CRUD genéricos.
- Usa componentes y tokens definidos en `docs/03-ui.md`.

---

## 12. Pruebas y puertas de calidad

Como mínimo, al finalizar cada tarea ejecuta lo aplicable:

```bash
php artisan test
./vendor/bin/pint --test
npm run build
```

Cuando existan análisis estáticos configurados, también deben pasar.

No ejecutes `migrate:fresh` sobre `skyvip`. Usa un entorno de pruebas separado.

Reglas críticas que requieren pruebas:

- estados y transiciones;
- conflictos de aeronave, piloto e instructor;
- conversión de cotización;
- cálculo tarifario;
- Hobbs y Flight;
- combustible;
- cierre operacional y administrativo;
- acreditación de estudiantes;
- mantenimiento;
- margen directo;
- permisos;
- idempotencia.

---

## 13. Git

- Rama de desarrollo objetivo: `codex/mvp-demo`.
- Commits pequeños y semánticos.
- Formato recomendado:

```text
feat(flights): add operational closure
test(maintenance): cover flight-hour thresholds
refactor(pricing): centralize quote calculation
docs(product): update demo scope
```

No usar mensajes como `fix`, `changes` o `update`.

El merge a `main` solo se realiza cuando la tarea de liberación esté `READY` y todas las puertas de calidad pasen.

---

## 14. Definición de terminado

Una tarea está terminada únicamente cuando:

- cumple todos sus criterios;
- las pruebas aplicables pasan;
- el build pasa cuando toca interfaz;
- no introduce lógica duplicada;
- respeta arquitectura y permisos;
- actualiza documentación;
- no expone secretos;
- deja el árbol coherente;
- actualiza `BACKLOG.md`;
- crea un commit;
- reporta archivos modificados, pruebas y pendientes reales.
