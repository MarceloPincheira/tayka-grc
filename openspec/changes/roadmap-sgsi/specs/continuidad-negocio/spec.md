# Spec Delta

## Purpose

Determinar cuánto puede interrumpirse cada proceso y comprobar mediante simulacros si la empresa puede recuperarlo a tiempo.

## ADDED Requirements

### Requirement: 7.1.1 Análisis de impacto en el negocio
Tayka GRC SHALL registrar por empresa y proceso el análisis de impacto en el negocio (BIA), el cargo responsable, los impactos según la duración de la interrupción, el período máximo tolerable, el tiempo objetivo de recuperación (RTO) y el punto objetivo de recuperación (RPO).

#### Scenario: Dependencias de un proceso crítico
- **WHEN** el responsable relaciona el proceso con servicios, activos y proveedores del inventario
- **THEN** el análisis muestra las dependencias autorizadas, su criticidad y los objetivos de recuperación de esa empresa.

#### Scenario: Tiempo de recuperación incompatible
- **WHEN** se intenta guardar un RTO superior al período máximo tolerable
- **THEN** se rechaza el valor y se conserva el análisis anterior.

### Requirement: 7.1.2 Planes de contingencia y recuperación
Tayka GRC SHALL vincular al BIA planes versionados por empresa con criterios de activación, responsables, recursos, pasos de operación temporal, recuperación y retorno al servicio.

#### Scenario: Revisión de un plan
- **WHEN** el responsable actualiza la secuencia de recuperación ante un cambio de proveedor
- **THEN** se conserva la versión anterior con su BIA y queda constancia de la nueva secuencia, su autor y la fecha.

#### Scenario: Proveedor común a dos filiales
- **WHEN** una persona autorizada en una sola filial intenta abrir el plan de la otra desde la ficha compartida del proveedor
- **THEN** se deniega el acceso al plan y a sus anexos.

### Requirement: 7.1.3 Simulacros y mejoras
Tayka GRC SHALL programar simulacros por empresa, escenario, fecha y versión del plan, registrar participantes, resultados y evidencias, y vincular las desviaciones con acciones de mejora, responsables y plazos.

#### Scenario: Recuperación parcial
- **WHEN** el simulacro cumple el RTO pero la pérdida de datos medida en tiempo supera el RPO
- **THEN** se muestran ambos resultados por separado y se puede seguir la acción de mejora desde el ejercicio aunque cambien los objetivos después.

#### Scenario: Interrupción simulada
- **WHEN** se cierra un ejercicio con objetivos incumplidos
- **THEN** el resultado permanece en continuidad sin generar un incidente real ni alterar sus indicadores.

#### Scenario: Evidencia con permiso vencido
- **WHEN** caduca el acceso al simulacro antes de descargar su evidencia
- **THEN** se deniega la descarga aunque se conserve el enlace.
