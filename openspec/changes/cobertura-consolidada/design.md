## Context

La matriz actual añade una columna por sociedad, por lo que el ancho crece con el grupo. Los cálculos existentes distinguen implementación y verificación y mantienen el estado corporativo aunque el detalle esté limitado por permisos o filtros.

## Decisions

- Presentar una fila por control y el estado corporativo completo. Permitir desplegar los servicios por sociedad con su estado y abrir la ficha existente.
- Mostrar el nombre del grupo declarado cuando esté disponible, o la empresa si solo hay una, y una descripción neutra en otro caso.
- Mantener el agregado calculado por el servidor y no deducir el cumplimiento de las filas visibles. Un control no está verificado si alguna sociedad aplicable no lo está.
- Comunicar por separado implementación y verificación, incluso con implementación al 100 %.
- Mantener filtros, navegación por teclado, contraste y accesibilidad en ambos temas.

## Risks / Trade-offs

Una decisión ausente no es lo mismo que una exclusión justificada. Mantener visible la ausencia y preservar el agregado de la regla existente. El detalle solo contiene datos autorizados. No inferir información oculta.

## Criterios de presentación

La cobertura resume las decisiones aplicables registradas. La ausencia de una decisión visible se identifica en la ficha y no se interpreta como una exclusión ni como cumplimiento. La implementación y la verificación se presentan por separado. Una verificación pendiente impide mostrar el control como verificado incluso cuando la implementación alcanza el 100 %.

La madurez conserva la evaluación por alcance y la ponderación existente. La tabla y la leyenda del radar agrupan visualmente las evaluaciones por control. El gráfico y los promedios siguen representando alcances, por lo que sus cifras pueden ocultar diferencias entre sociedades. No se crea una evaluación corporativa ni se asigna automáticamente a otra empresa.

La prueba unitaria de agrupación y los criterios de estado se ejecutaron primero en rojo y después en verde. Las pruebas de navegador del recorrido y la cobertura de ocho alcances se agregaron como regresión después de la implementación.
