# SKY VIP MVP Demo Release

## Estado

- Rama: `codex/mvp-demo`.
- Alcance completado: PWA, flujo principal, permisos, responsive, datos demo y verificaciones finales.
- REL-003 sigue pendiente: no se hizo merge a `main`.

## Validaciones finales

- `php artisan test` - 184 passed, 926 assertions.
- `./vendor/bin/pint --test` - passed.
- `npm run build` - passed.
- `php artisan migrate:status` - todas las migraciones ejecutadas hasta `2026_07_11_222300_add_source_to_alerts_table`.

## Demo

- Guia: `DEMO.md`.
- Restauracion segura: `php artisan skyvip:demo:restore --force`.
- El comando restaura solo datos ficticios mediante seeders idempotentes; no trunca, no borra tablas y no recrea `skyvip`.

## Limitaciones conocidas

- Tarifas, IVA, recargos, costos y margen son provisionales.
- Mantenimiento demo no representa frecuencias certificadas.
- Combustible usa estrategia provisional `first_active`.
- PWA no cachea pantallas autenticadas con datos operativos.
