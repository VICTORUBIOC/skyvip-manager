# Laravel

## Base técnica

- Laravel 12.
- MySQL.
- Base local: `skyvip`.
- Testing con base separada.

## Convenciones

- Actions en `app/Actions`.
- Services por capacidad reutilizable.
- Enums en `app/Enums`.
- Value objects en `app/ValueObjects`.
- Policies para autorización.
- Jobs y Notifications cuando el proceso lo requiera.

## Fechas

- Zona visible: `America/Guayaquil`.
- Almacenamiento UTC cuando sea viable.
- La configuracion versionada fija `America/Guayaquil`.
- Locale versionado: `es`; Faker: `es_ES`.

## Datos

- Moneda inicial: USD.
- Dinero en `decimal`.
- Horas, Hobbs, Flight y combustible en `decimal`.
- Estados como `string` con casts a enums PHP.

`CLOSE-002` usa `config/skyvip.php` para marcar como provisional el redondeo de minutos desde contadores decimales.
`STUDENT-001` usa `config/skyvip.php` para marcar como provisional el redondeo de minutos `Flight` a horas acreditadas de estudiante.
`MAINT-002` usa enums PHP para base de contador y estado de evento de mantenimiento; las reglas sin intervalo configurado no generan eventos.
`FIN-001` usa `config/skyvip.php` para costos directos demo y enums PHP para fuentes de entradas financieras.
`FIN-002` agrega la categoria financiera `direct_margin` para no guardar margen como ajuste generico.
Los costos operacionales por aeronave se guardan en `aircraft.fuel_unit_cost` y `aircraft.aircraft_hourly_cost`; los contadores Hobbs y Flight permanecen separados en la misma aeronave.
`ALERT-001` usa `config/skyvip.php` para el umbral demo de combustible y enums PHP para estado y fuente base de alertas.

## Seguridad

Toda restricción debe existir en navegación, Policies, Actions, consultas, endpoints y acceso directo por URL.

## Permisos iniciales

`STACK-002` configura `spatie/laravel-permission` con roles y permisos base.

Roles:

- Administrador.
- Gerencia.
- Operaciones.
- Piloto.
- Instructor.
- Mantenimiento.

Permisos base:

- `admin.panel.access`
- `operations.view`
- `flights.view`
- `flights.create`
- `flights.update`
- `flights.change-status`
- `flights.record-parameters`
- `flights.operational-close`
- `flights.administrative-close`
- `checklists.execute`
- `fuel.record-movements`
- `quotes.view`
- `quotes.create`
- `quotes.update`
- `quotes.change-status`
- `quotes.convert`
- `students.view`
- `maintenance.view`
- `alerts.view`
- `users.view`
- `users.create`
- `users.update`
- `users.delete`

El acceso al panel Filament requiere `admin.panel.access`. El usuario demo ficticio es `Victor Rubio` con correo `victor.rubio@skyvip.test` y rol `Administrador`.

`QUOTE-002` agrega `QuotePolicy` y permisos granulares para crear y editar cotizaciones. `QUOTE-003` agrega permisos para cambiar estado; el sprint correctivo `QUOTE-LIFE-001` elimina la aprobacion separada.
Administrador recibe todos los permisos vigentes; Gerencia y Operaciones pueden crear, editar, cambiar estado y convertir cotizaciones. Piloto, Instructor y Mantenimiento no reciben permisos de escritura sobre cotizaciones.
`FLIGHT-001` agrega `FlightPolicy`; Gerencia y Operaciones pueden crear/editar vuelos programados.
`FLIGHT-002` agrega `flights.change-status`; Gerencia, Operaciones, Piloto e Instructor pueden ejecutar transiciones operativas permitidas.
`FLIGHT-006` restringe el detalle y la agenda: Administrador, Gerencia y Operaciones ven todos los vuelos; Piloto e Instructor ven solo vuelos donde su registro `pilots.user_id` coincida como piloto o instructor.
`CLOSE-003` agrega `flights.operational-close`; Gerencia y Operaciones pueden ejecutar el cierre operacional.
`CLOSE-004` agrega `flights.administrative-close`; Gerencia puede ejecutar el cierre administrativo.
`FUEL-001` agrega `fuel.record-movements`; Gerencia y Operaciones pueden registrar movimientos del libro de combustible.
`aircraft-operational-settings.manage` permite a Administrador, Gerencia y Mantenimiento gestionar costos y contadores por aeronave; el acceso directo y la Action verifican el permiso.

## Configuracion provisional

`skyvip.fuel.flight_consumption_source` identifica el movimiento derivado de consumo por vuelo. `skyvip.fuel.default_location_strategy` queda en `first_active` como criterio demo provisional hasta contar con una regla operacional confirmada.

## Migraciones

- Mantener claves foráneas, índices y restricciones.
- No usar cascadas que destruyan trazabilidad operacional.
- No ejecutar `migrate:fresh`, `db:wipe`, `DROP` o equivalentes sobre `skyvip` sin aprobación explícita.
- Las pruebas usan SQLite en memoria desde `phpunit.xml`, separado de la base local `skyvip`.
