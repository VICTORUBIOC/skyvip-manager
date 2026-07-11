# Reglas de negocio

## Principios

- Todo vuelo es la fuente central de la operación.
- Un dato se registra una sola vez.
- Los efectos derivados se automatizan desde reglas explícitas.
- No inventar reglas aeronáuticas, tributarias, financieras ni de mantenimiento.

## Cotizaciones

- Deben guardar snapshot de tarifa, tiempo, descuento, IVA y recargos.
- La conversión a vuelo requiere cotización aprobada.
- La conversión debe ser transaccional e idempotente.

## Vuelos

- Controlar conflictos de aeronave, piloto e instructor.
- Registrar historial de estados.
- Vuelos cerrados no se eliminan.
- El detalle del vuelo es la pantalla operacional principal.

## Cierre

El cierre de vuelo no puede duplicar:

- horas del estudiante;
- movimientos de combustible;
- contadores;
- costos;
- eventos de mantenimiento;
- alertas.

## Parámetros

Hobbs y Flight son contadores separados. Nunca se combinan en un único horómetro.

## Demo

Cuando una regla real falte, usar una configuración provisional claramente marcada y datos ficticios.

## Vocabulario base

`DATA-001` define enums iniciales para estados y categorias operativas. Estos enums son vocabulario tipado para evitar strings magicos; no definen por si solos transiciones, permisos, formulas ni reglas definitivas.
