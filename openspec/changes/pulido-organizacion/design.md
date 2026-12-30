# Design

## Context

El alcance funcional separa fichas, cuentas y cargos. La arquitectura mantiene la autorización en servidor y la navegación en Inertia.

## Goals / Non-Goals

Preservar identidad y contexto en enlaces y formularios. Se mantienen las políticas, la bitácora y el alcance de los datos entregados.

## Decisions

- Resolver identificadores solo entre las personas visibles. La consulta individual y el diálogo de alta son estados distintos.
- Al filtrar, conservar la selección explícita aunque quede fuera de los resultados. Hasta que se elija una coincidencia, se ocultan las acciones de ficha.
- Reconstruir rutas internas desde el módulo y el registro guardado. La cabecera de origen solo aporta una página validada, siguiendo el patrón de Capacitación.
- Usar el identificador de la solicitud creada o respondida y aplicar la comprobación existente de Privacidad. El foco y el texto identifican el destino incluso en móvil.

## Risks / Trade-offs

Cuando el navegador omite la referencia, el regreso usa la primera página. La numeración puede variar si cambian los registros. OWASP A01 y A08, MITRE ATT&CK T1078 y T1565, CIS 6, 8 y 16 orientan las pruebas de acceso restringido, integridad de destinos y validación de entradas. El alcance se limita a estos recorridos y no constituye certificación. Queda fuera el análisis de infraestructura.
