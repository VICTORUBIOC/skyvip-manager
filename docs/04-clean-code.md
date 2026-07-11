# Clean Code

## Objetivo

El código debe ser fácil de cambiar sin perder reglas de negocio ni trazabilidad operacional.

## Reglas

- Una clase, una responsabilidad clara.
- Una Action, una operación de negocio.
- Nombres explícitos y específicos.
- Comentarios solo para orientar bloques no obvios.
- Validaciones complejas y cálculos fuera de la presentación.
- Enums para estados.
- Value objects solo cuando reduzcan ambigüedad.

## Evitar

- `GeneralService`, `HelperService`, `ManagerService`.
- Strings mágicos para estados.
- `float` en dinero, combustible, horas o contadores.
- Duplicación de fórmulas.
- Procesos completos dentro de Models.
- Lógica de negocio en widgets, Resources, Pages o controladores.

## Refactor

Refactorizar solo cuando reduzca riesgo real, duplicación significativa o complejidad local. No ampliar alcance fuera de la tarea activa.
