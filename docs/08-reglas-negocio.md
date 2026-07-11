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

`QUOTE-001` agrega un servicio de pricing provisional en `app/Services/Pricing/QuotePricingService.php`.
El calculo usa tarifa horaria, estimado de ruta, tiempo facturable, descuento, recargos activos, forma de pago e IVA configurable.
La configuracion vive en `config/skyvip.php` y queda marcada como demo/provisional; no define reglas finales tributarias, financieras ni comerciales.

`QUOTE-002` crea y edita cotizaciones desde Actions transaccionales en `app/Actions/Quotes`.
Las cotizaciones nuevas quedan en estado `draft`, la edicion recalcula snapshot/cargos y solo se permite mientras la cotizacion este en borrador.
Los cambios de estado, aprobacion e historial quedan para `QUOTE-003`.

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
