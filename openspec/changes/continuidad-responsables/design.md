## Context

Los catálogos de área, cargo y función son independientes. Una persona puede tener varios cargos. El alcance funcional y la arquitectura de Tayka exigen trazabilidad y permisos acotados por empresa y vigencia.

## Goals / Non-Goals

Conservar la responsabilidad ante un cambio de titular. Mantener la identidad individual en actos ejecutados, firmas, turnos, auditoría y concesiones.

## Decisions

- Referencia a cargo con clave foránea propia. El recurso determina la empresa. El catálogo es corporativo. Para la RACI de proveedores y clientes, el ámbito es corporativo.
- El inicio de cada asignación es inclusivo y el término exclusivo. Una baja termina la elegibilidad. Un cargo puede tener varios titulares. La autorización se evalúa por acción y recurso.
- Permitir una vacante visible en registros de gobierno. Exigir destinatarios habilitados al iniciar solicitudes de evidencia. Conservar los pendientes durante el relevo.
- La SoA utiliza el identificador devuelto al crear el alcance, incluso si hay altas simultáneas. Guardar el alcance o el cargo no guarda la decisión.

## Risks / Trade-offs

Una equivalencia automática entre persona y cargo puede trasladar acceso a otra empresa. Los vínculos históricos se conservan separados y se revisan explícitamente. Se rechazan las plantillas de intercambio incompatibles.

## Migration Plan

Migrar antes de activar la interfaz y reiniciar trabajadores. Conservar una copia previa. Bloquear la reversión que destruiría referencias a cargo. Revisar pendientes, titulares y plantillas tras el cambio.

## Open Questions

Cada empresa debe confirmar los cargos de sus registros históricos y las personas que los ocupan.
