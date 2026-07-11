# Filament

## Estado

Filament se instaló en `STACK-001`.

## Versión instalada

- `filament/filament`: `5.6.8`
- Panel inicial: `/admin`
- Provider: `App\Providers\Filament\AdminPanelProvider`

## Uso esperado

- Resources para administración y CRUD donde corresponda.
- Pages para flujos operacionales críticos.
- Widgets para KPIs y alertas.
- Policies para seguridad real.

## Reglas

- Ocultar navegación no es autorización.
- No calcular negocio dentro de Resources, Pages o Widgets.
- Invocar Actions para operaciones.
- Usar componentes consistentes con [03-ui.md](03-ui.md).

## Panel

El panel debe priorizar operación diaria, detalle de vuelo y dashboards por rol. Las pantallas críticas no deben parecer CRUD genéricos.

## Acceso

Desde `STACK-002`, el panel `/admin` usa `User::canAccessPanel()` y requiere el permiso `admin.panel.access`. La navegación por rol se implementará en `UI-002`.
