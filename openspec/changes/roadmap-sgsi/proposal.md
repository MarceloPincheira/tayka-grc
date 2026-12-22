# Proposal

## Why

El responsable del SGSI necesita distinguir un aviso de una tarea, explicar el estado corporativo y resolver pendientes sin perder el contexto de cada sociedad. Incorporar documentación previa y asistir a quienes la revisan exige conservar procedencia, autoría y límites de acceso.

## What Changes

1. Unificar el trabajo diario, el calendario, la búsqueda y la navegación por alcance. Corregir el seguimiento de solicitudes y lotes de evidencias.
2. Ampliar el conector de consultas con acceso local desde Claude Code y Desktop, permisos explícitos, propuestas revisables y operaciones delimitadas.
3. Incorporar carpetas, libros y documentos mediante simulación, conciliación, aprobación y reversión protegida.
4. Asociar originales, cotejar versiones y distribuir cambios documentales según su impacto.
5. Conectar dependencias, no conformidades, verificaciones de eficacia, terceros y recertificación.
6. Preparar expedientes y comparar cortes preservados para auditoría, comité y dirección.
7. Añadir continuidad, capacitación, cambios y privacidad.

Se excluye la fase 8. Se conserva el alcance vigente de las funciones 1 a 29, incluida la retirada de la función 11, el trabajo sin IA y el conector remoto. Instalar el conector local no requiere contratar una API de inferencia ni publicar el servidor en Internet. Las operaciones de escritura requieren habilitación independiente.

## Capabilities

### New Capabilities

- `trabajo-personal` agrupa pendientes, calendario y paneles por perfil.
- `navegacion-operativa` cubre buscador, preferencias, selección y edición contextual.
- `seguimiento-evidencias` explica verificaciones pendientes, solicitudes existentes y avance por lote.
- `mcp-local` conecta al usuario con herramientas autorizadas y auditables.
- `propuestas-asistidas` separa sugerencias, confirmación y ejecución.
- `incorporacion-sgsi` controla lotes, procedencia, conflictos y reversión.
- `revision-documental` conserva fuentes, revisiones, distribución y efectos.
- `relaciones-eficacia` vincula dependencias, cambios de respaldo y correcciones verificadas.
- `revisiones-operativas` coordina excepciones, plazos, accesos, terceros y aprendizaje.
- `preparacion-auditoria` reúne expedientes y listas reutilizables.
- `revision-direccion` preserva cortes, indicadores, informes y acuerdos.
- `continuidad-negocio` mantiene análisis de impacto, planes y ejercicios.
- `capacitacion` gestiona campañas y evaluación del aprendizaje.
- `cambios-organizacionales` registra autorización, despliegue y revisión.
- `privacidad` relaciona tratamientos, titulares, retención e incidentes.

### Modified Capabilities

No hay especificaciones consolidadas en openspec/specs. Los contratos previos se mantienen en los cambios correspondientes.

## Impact

Se amplían los módulos Laravel y sus páginas Inertia y Vue. Los cambios de datos serán aditivos y las pruebas usarán información sintética. Se conservan el acceso por empresa y por registro, las versiones históricas, el registro de actividad y la separación entre implementación y verificación. El alcance aprobado, los límites y las decisiones de operación se detallan en design.md.
