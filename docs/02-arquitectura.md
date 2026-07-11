# Arquitectura

## Estilo

Monolito modular Laravel 12.

## Capas

### Presentación

- Filament Resources.
- Filament Pages.
- Widgets.
- Componentes Livewire.
- Controladores cuando sean necesarios.
- Form Requests o validación de formularios.

Responsabilidad: validar formato, autorizar, invocar casos de uso y presentar resultados.

### Aplicación

Casos de uso en `app/Actions`, agrupados por dominio:

- `Quotes`
- `Flights`
- `Checklists`
- `Fuel`
- `Students`
- `Maintenance`
- `Finance`

Cada Action representa una operación concreta y usa transacciones cuando coordina múltiples escrituras.

### Dominio y servicios

Servicios reutilizables:

- `app/Services/Scheduling`
- `app/Services/Pricing`
- `app/Services/Maintenance`
- `app/Services/Finance`
- `app/Services/Alerts`

Enums y value objects viven en `app/Enums` y `app/ValueObjects` cuando aporten claridad real.

### Infraestructura

- Eloquent.
- MySQL.
- Jobs.
- Notifications.
- Filesystem.
- Integraciones futuras.

## Reglas

- No introducir Repository Pattern por defecto.
- No crear servicios genéricos.
- No duplicar fórmulas ni transiciones.
- No esconder seguridad solo en navegación.
- Mantener idempotencia en cierres y procesos reintentables.
