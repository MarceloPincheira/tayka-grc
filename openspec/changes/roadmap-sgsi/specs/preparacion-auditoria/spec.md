# Spec Delta

## Purpose

Detectar brechas antes de una auditoría y reunir el respaldo autorizado de cada requisito sin perder la trazabilidad de las versiones.

## ADDED Requirements

### Requirement: 6.1 Diagnóstico previo a la auditoría
Tayka GRC SHALL identificar por marco, sociedad, alcance y fecha los requisitos aplicables con evidencias ausentes, vencidas o pendientes de revisión, pruebas no conformes y acciones abiertas.

#### Scenario: Preparar la revisión
- **WHEN** el oficial ejecuta el diagnóstico para una auditoría con un respaldo vencido y una prueba no conforme
- **THEN** ve cada brecha, el requisito afectado, su causa y responsable y puede abrir los registros que la explican.

#### Scenario: Diagnóstico parcial
- **WHEN** la consulta solo cubre una parte autorizada del alcance de auditoría
- **THEN** se indica la cobertura parcial sin declarar preparado todo el alcance ni revelar registros restringidos.

### Requirement: 6.2 Expediente autorizado e indexado
Tayka GRC SHALL reunir las versiones exactas de los respaldos autorizados para cada auditoría, indexarlas por requisito y control y registrar autorizaciones, generación, consultas y descargas con actor, fecha y resultado.

#### Scenario: Consulta por el auditor designado
- **WHEN** un auditor de certificación con autorización individual vigente consulta su expediente de solo lectura
- **THEN** encuentra solo los elementos incluidos en su autorización y puede seguir cada entrada del índice hasta su versión de origen y fecha de corte.

#### Scenario: Pérdida de permiso
- **WHEN** vence la autorización de un respaldo antes de generar el expediente o descargar una copia ya preparada
- **THEN** se impide entregar el conjunto que lo contiene y se registra la denegación sin exponer el índice ni los archivos restringidos.

### Requirement: 6.3 Listas de comprobación reutilizables
Tayka GRC SHALL permitir preparar listas versionadas por marco y alcance y reutilizar sus preguntas, criterios y evidencias esperadas en auditorías independientes.

#### Scenario: Nueva auditoría
- **WHEN** se inicia una auditoría con una lista utilizada en el período anterior
- **THEN** se identifica la versión elegida y cada punto admite su propio resultado, observación, evidencia y hallazgo sin heredar respuestas previas.

#### Scenario: Revisión posterior de la lista
- **WHEN** se elimina una pregunta de la plantilla tras iniciar la auditoría
- **THEN** la auditoría conserva la pregunta, sus respuestas y la referencia a la versión original.
