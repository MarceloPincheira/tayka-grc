# Análisis de madurez por decisión

## Context

La unidad de comparación es la decisión de aplicabilidad de un control y su edición para una empresa, servicio y período. El SGSI sigue siendo corporativo.

## Goals / Non-Goals

El usuario evalúa y compara controles en Madurez. La evaluación se acredita con la regla de evidencia vigente. No se importan casos, calificaciones ni textos de terceros. La muestra es libre. Se conservan los flujos existentes de riesgos, auditorías y acciones.

## Decisions

- Conservar current_level, target_level y justification como As-Is, objetivo y motivo del nivel actual. Añadir projected_level, projected_reason y target_reason opcionales en conjunto. La proyección estima el resultado de las mejoras y puede ser menor, igual o mayor que el objetivo. No se rellena retrospectivamente.
- Usar las decisiones visibles de la fecha consultada. Agrupar los controles del Anexo A por familia a partir del código cuando se reconoce y el resto por marco. El radar conserva valores ausentes. Calcular el promedio global por decisión evaluada, con base explícita para la proyección y sin promediar promedios de temas.
- La selección se hace sobre los datos autorizados de la vista, sin modificar las decisiones de aplicabilidad. La clasificación indica el tamaño relativo de la brecha, separando el logro o la superación de la meta de la priorización del riesgo.

## Risks / Trade-offs

Las versiones sin autorización se omiten. La escala orienta el juicio del evaluador sin asignar niveles automáticos ni presuponer una exigencia de certificación. Queda abierta la posible incorporación de una exportación específica si la organización la necesita.
