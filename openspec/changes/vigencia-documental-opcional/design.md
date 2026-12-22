## Context

El formulario, la validación y el almacenamiento exigen un límite superior. Varias consultas comparan ese límite con una fecha. Los vencimientos de evidencia se gestionan aparte.

## Goals / Non-Goals

Admitir vigencias abiertas de documentos, explicar los destinatarios y el plazo de lectura. Mantener las autorizaciones, las notificaciones y los plazos propios de evidencias, obligaciones y contratos.

## Decisions

Agrupar las decisiones en una sola vista, con secciones, indicaciones junto a cada campo y un resumen de destinatarios que se actualiza con los filtros. Mantener visibles las acciones de borrador.

Guardar un extremo abierto como NULL en versiones y emisiones. Mantener la unicidad de presentación incluyendo las emisiones sin fecha. Agrupar la comprobación de fecha nula o suficiente con el resto de restricciones de cada consulta. Representar la ausencia con «Sin vencimiento» en consultas, plantillas y exportaciones. Los días de lectura y filtros no cambian de significado.

## Risks / Trade-offs

Una condición de vigencia sin agrupar podría ampliar accesos. Verificar denegación, inicio futuro, sustitución, lectura y retiro con Pest (OWASP A01, MITRE ATT&CK T1078, CIS 6 y 16). Probar además filtros, ayudas y fecha vacía en interfaz.

## Migration Plan

Aplicar la migración antes de aceptar valores nulos. La reversión debe detenerse si existen versiones o emisiones sin fecha final para evitar inventar fechas o perder historial.
