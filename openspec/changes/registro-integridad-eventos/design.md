# Design

## Context

La [propuesta](proposal.md) complementa la bitácora existente de consultas sensibles, exportaciones y acciones que requiere el alcance funcional. Se conservan las políticas RBAC, la identidad de Fortify y las transacciones del monolito. El servidor y la base local son dominios de confianza distintos de la custodia externa.

## Goals / Non-Goals

Se busca explicar un cambio por campo y detectar actividad sin contexto o con resultado denegado. No se reconstruye el pasado ni se atribuye a una persona el uso de credenciales compartidas. Una alerta requiere investigación. Se excluyen contenido de archivos y cuerpos de peticiones.

## Decisions

1. PostgreSQL agrega en `system_events` las columnas `id, occurred_at, request_id, actor_id, db_role, source, event, object_type, object_id, result, reason, details, prev_hash, event_hash`. La conexión recibe `tayka.request_id`, `tayka.actor_id`, `tayka.source` desde middleware y trabajos, con limpieza incluso ante error. El origen predeterminado es `database`. Laravel usa `tayka_append_event(event,object_type,object_id,result,reason,details::jsonb)`. Resultados `ok, denied, failed`. Una razón no nula indica revisión.
2. Disparadores sobre las tablas de negocio vigentes, identidad, permisos y eventos de negocio capturan `data.insert`, `data.update`, `data.delete` y `data.truncate`. Se excluyen infraestructura efímera, migraciones y el registro técnico. Las diferencias quedan en `details.changes` por columna con `before` y `after` seguros o marca `redacted`. Solo se exponen valores escalares admitidos. Cambios directos, de privilegios y de la bitácora se distinguen mediante `unattributed_change`, `privilege_change` y `audit_mutation`. Los vaciados se registran sin copiar las filas.
3. Una huella SHA-256 por evento enlaza el anterior. Se serializa la incorporación y se prohíbe modificar el historial. El comando de verificación recalcula huellas, enlaces y cobertura y genera o valida un comprobante de cabecera autenticado con HMAC fuera de la base. No se confía en la continuidad numérica de secuencias tras reversiones.
4. En `/bitacora/sistema` se aplican la consulta global de bitácora y la proyección diferenciada de campos, en el servidor. Filtros paginados y detalle de cambios para el OSI. Se reutilizan los componentes del sistema de diseño y las sesiones de navegador aisladas.

## Risks / Trade-offs

La serialización incrementa la contención de escritura. Se debe medir con la carga de destino, separar credenciales de administración y sacar comprobantes de forma periódica. Una cuenta privilegiada de infraestructura puede alterar la configuración o la identidad declarada por su conexión. El control del servidor y de la clave permite generar otros comprobantes. Para una garantía independiente se requiere custodia externa, identidad individual, tiempo confiable y separación de funciones.

## Migration Plan

Instalar en una base respaldada. Verificar cobertura, generar y custodiar el primer comprobante, repetir el control tras cada migración y antes de reanudar operaciones tras restaurar. Evitar retirar la tabla con registros. Ante sospecha preservar respaldos y el comprobante independiente antes de investigar.

## Open Questions

Quedan por decidir para cada instalación retención, responsable de custodia, frecuencia de sellado, integración con alertas externas y necesidad de firma individual o sellado de tiempo independiente.
