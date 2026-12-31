## Context

La empresa se deducía de una decisión de aplicabilidad. La identidad corporativa del SGSI reúne a las empresas y una declaración puede delimitar un servicio. La creación de una obligación antecede con frecuencia a esas decisiones.

## Goals / Non-Goals

Registrar una norma una vez, proponer el grupo y admitir excepciones explícitas. Mantener la trazabilidad y el acceso específico de cada sociedad. Conservar la semántica de los flujos individuales, las decisiones ya tomadas y el catálogo de marcos.

## Decisions

- Guardar una fila por sociedad con company_id, batch_id y retirada lógica mediante withdrawn_at. Las filas antiguas pueden seguir resolviendo la empresa desde decision_id. La selección se materializa al guardar. Las incorporaciones futuras requieren confirmar un nuevo alcance.
- La identidad de grupo compartido incluye todas las empresas autorizadas. Si solo hay declaración, usar sus miembros como selección inicial. En otros casos iniciar con una empresa explícita o la única disponible. Los filtros de lectura no determinan el conjunto guardado.
- Comprobar acceso a la fila de origen y cada destino, bloquear el conjunto y auditar las altas, ediciones y retiradas en una transacción. Conservar vínculos de decisiones anteriores y sus evidencias sin replicarlos. Admitir entradas heredadas de una decisión para integraciones.
- Distinguir entre el control de catálogo y sus decisiones por empresa, servicio y período en los flujos colectivos. Mantener la política de autorización y conservar los identificadores finales en los envíos. Aplicabilidad acepta una lista opcional de sociedades dentro de su declaración.
- Proteger la lectura y la edición en el servidor y comprobar la interfaz con Pest, Vitest y recorridos Playwright aislados.

## Risks / Trade-offs

No agrupar registros anteriores por similitud de textos. No interpretar una empresa oculta por permisos como desmarcada. Evitar que una obligación de una sede altere las de otras al actualizar estados o respaldos. La actualización automática por cambios futuros en el padrón queda abierta.
