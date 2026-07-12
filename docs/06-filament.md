# Filament

## Estado

Filament se instaló en `STACK-001`.

## Versión instalada

- `filament/filament`: `5.6.8`
- Panel canónico: `/admin`
- Provider: `App\Providers\Filament\AdminPanelProvider`

## Uso esperado

- Resources para administración y CRUD donde corresponda.
- Pages para flujos operacionales críticos.
- Widgets para KPIs y alertas.
- Policies para seguridad real.
- Filament es la interfaz principal y única de la aplicación autenticada.
- `/dashboard`, `/login` y `/register` no deben mostrar la experiencia del Laravel Starter Kit durante la demo.

## Reglas

- Ocultar navegación no es autorización.
- No calcular negocio dentro de Resources, Pages o Widgets.
- Invocar Actions para operaciones.
- Usar componentes consistentes con [03-ui.md](03-ui.md).

## Panel

El panel debe priorizar operación diaria, detalle de vuelo y dashboards por rol. Las pantallas críticas no deben parecer CRUD genéricos.

El sprint correctivo `NAV-001` fija Light mode global, deshabilita el selector dark para la demo y usa componentes nativos de Filament para formularios, tablas, acciones, modales, badges y notificaciones.

## Acceso

Desde `STACK-002`, el panel `/admin` usa `User::canAccessPanel()` y requiere el permiso `admin.panel.access`. La navegación por rol se implementará en `UI-002`.
