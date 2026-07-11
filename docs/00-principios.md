# Principios SKY VIP

## Principio rector

Rápido en interfaz, serio en arquitectura.

La plataforma debe permitir operar vuelos con velocidad en escritorio y móvil, sin sacrificar trazabilidad, permisos ni consistencia de datos.

## Fuentes de verdad

- El código versionado.
- `BACKLOG.md`.
- La documentación en `docs/`.
- Las pruebas automatizadas.

Las conversaciones externas no son fuente de verdad.

## Criterios de decisión

1. Mantener el vuelo como centro de la operación.
2. Registrar cada dato una sola vez.
3. Automatizar efectos derivados desde reglas explícitas.
4. Preservar trazabilidad antes que simplificar destructivamente.
5. Evitar reglas aeronáuticas, financieras o tributarias inventadas.

## Alcance del MVP

El MVP es una demo operativa interna. Debe cubrir el flujo principal desde cotización hasta vuelo, cierre y dashboards, usando datos ficticios cuando falten reglas reales.

## Restricciones

- No instalar dependencias sin tarea del backlog.
- No ejecutar acciones destructivas sobre `skyvip`.
- No mezclar Hobbs y Flight.
- No usar `float` para dinero, combustible, horas o contadores.
- No poner lógica de negocio en vistas, Resources, Pages, widgets o controladores.

## Mapa documental

- Producto: [01-producto.md](01-producto.md)
- Arquitectura: [02-arquitectura.md](02-arquitectura.md)
- UI: [03-ui.md](03-ui.md)
- Clean code: [04-clean-code.md](04-clean-code.md)
- Laravel: [05-laravel.md](05-laravel.md)
- Filament: [06-filament.md](06-filament.md)
- Testing: [07-testing.md](07-testing.md)
- Reglas de negocio: [08-reglas-negocio.md](08-reglas-negocio.md)
- Base de datos: [09-base-datos.md](09-base-datos.md)
- KPIs: [10-kpis.md](10-kpis.md)
- Roadmap: [11-roadmap.md](11-roadmap.md)
