# Demo SKY VIP MVP

## Credenciales ficticias

| Rol | Nombre | Email | Password |
|---|---|---|---|
| Administrador | Victor Rubio | `victor.rubio@skyvip.test` | `password` |
| Gerencia | Gerencia Demo | `gerencia.demo@skyvip.test` | `password` |
| Operaciones | Operaciones Demo | `operaciones.demo@skyvip.test` | `password` |
| Piloto | Piloto Demo | `piloto.demo@skyvip.test` | `password` |
| Instructor | Instructor Demo | `instructor.demo@skyvip.test` | `password` |
| Mantenimiento | Mantenimiento Demo | `mantenimiento.demo@skyvip.test` | `password` |

## Restaurar datos demo

Procedimiento seguro:

```bash
php artisan skyvip:demo:restore --force
```

El comando solo ejecuta seeders idempotentes con datos ficticios. No trunca tablas, no borra registros existentes y no recrea la base `skyvip`.

Evaluacion manual segura de alertas:

```bash
php artisan skyvip:evaluate-alerts
```

El comando revisa vuelos existentes y actualiza alertas deduplicadas. No borra datos ni cambia la estructura de la demo.

## Guion sugerido

Duracion estimada: 12 a 15 minutos.

1. Entrar con `victor.rubio@skyvip.test`.
2. Abrir Dashboard de Operaciones y mostrar KPIs, vuelos del dia, alertas y shell oscuro.
3. Abrir Cotizaciones.
4. Crear una cotizacion con cliente demo, aeronave `HC-CAI`, ruta demo y tipo de vuelo demo.
5. Enviar y aprobar la cotizacion.
6. Convertirla a vuelo asignando estudiante, piloto, instructor y hora de salida.
7. Abrir Vuelos y mostrar agenda responsive.
8. Abrir el detalle del vuelo.
9. Completar checklist.
10. Registrar Hobbs, Flight y combustible.
11. Cambiar el vuelo hasta completado.
12. Ejecutar cierre operacional.
13. Ejecutar cierre administrativo con usuario de Gerencia si se quiere demostrar separacion de rol.
14. Revisar actualizaciones: horas del estudiante, consumo de combustible, contadores de aeronave, mantenimiento, alertas, costos, margen y KPIs.
15. Entrar con cada rol ficticio y mostrar navegacion restringida: Gerencia, Operaciones, Piloto, Instructor y Mantenimiento.

## Datos que deben mostrarse

- Usuario Victor Rubio como Administrador.
- Vuelos proximos demo con `HC-CAI` y `HC-COV`.
- Cotizacion demo aprobable y convertible.
- Estudiante demo con inscripcion activa.
- Tanque demo SKY VIP y movimientos de combustible ficticios.
- Regla documental de mantenimiento y alertas demo.
- Ingresos, costos directos y margen directo provisional.
- Dashboards por rol con navegacion y acceso directo restringidos.

## Limitaciones a aclarar

- Tarifas, IVA, recargos y rentabilidad son provisionales y configurables.
- Mantenimiento no representa frecuencias certificadas.
- Combustible usa estrategia demo `first_active`.
- La demo no integra facturacion, pagos, meteorologia, tracking ni sistemas externos.
- La PWA usa cache conservador: no guarda pantallas autenticadas con datos operativos.
