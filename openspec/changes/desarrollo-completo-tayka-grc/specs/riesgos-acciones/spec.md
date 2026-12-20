# Spec Delta

## Purpose

Evaluar riesgos históricamente y coordinar su tratamiento mediante acciones compartidas y decisiones trazables.

## ADDED Requirements

### Requirement: Evaluación de riesgos
El sistema SHALL registrar escenario, activo, amenaza, vulnerabilidad, propietario, entidad y controles, así como fecha, responsable, escala, justificación y versiones de respaldo de cada evaluación inherente y residual.

#### Scenario: Fundamento de la evaluación residual
- **WHEN** se consulta una evaluación residual histórica
- **THEN** se identifican los controles verificados y las versiones de respaldo consideradas a la fecha de evaluación.

#### Scenario: Vencimiento de evidencia
- **WHEN** vence la última evidencia suficiente de un control que sustenta un riesgo
- **THEN** se señala la verificación pendiente y se conservan el valor y fecha de la última evaluación residual hasta una reevaluación.

### Requirement: Simulación aislada
El sistema SHALL permitir proyectar en borradores los efectos de añadir o quitar controles sin modificar la evaluación vigente.

#### Scenario: Mejora proyectada
- **WHEN** se simula un control que reduciría el riesgo residual de 15 a 10
- **THEN** se muestra 10 como proyectado y se conserva 15 como último residual evaluado; el borrador no se envía al comité ni crea un plan automáticamente.

#### Scenario: Aprobación de una mejora
- **WHEN** se aprueba una mejora sin reevaluar el riesgo con evidencia
- **THEN** permanece visible el último residual evaluado, con su fecha.

### Requirement: Aceptaciones y excepciones
El sistema SHALL conservar aceptaciones y excepciones con sus condiciones, límites, controles compensatorios y fecha de revisión cuando corresponda; el comité SHALL poder aprobar excepciones.

#### Scenario: Vencimiento de excepción
- **WHEN** se acerca el vencimiento o cambian las condiciones de una excepción
- **THEN** se avisa al oficial y la excepción con plazo no se renueva automáticamente.

#### Scenario: Aceptación de riesgo con plazo
- **WHEN** vence una aceptación de riesgo con plazo
- **THEN** la aceptación no se renueva automáticamente.

#### Scenario: Aprobación de excepción
- **WHEN** el comité aprueba una excepción
- **THEN** se conserva su decisión junto con los límites, controles compensatorios y fecha de revisión acordados.

### Requirement: Acción única con múltiples orígenes
El sistema SHALL mantener una identidad, responsable, plazo interno, avance y evidencia de cierre para una acción vinculada a uno o varios riesgos y a otros orígenes.

#### Scenario: Acción nacida de un hallazgo
- **WHEN** una acción creada desde un hallazgo se vincula después a dos riesgos
- **THEN** se conserva una única acción con su origen y se evalúa por separado su efecto sobre cada riesgo.

#### Scenario: Fechas comprometidas con terceros
- **WHEN** cambia el plazo interno de una acción con una fecha comprometida con un tercero
- **THEN** se conserva la fecha externa y se advierte al oficial si existe una discrepancia que la afecte.

### Requirement: Impacto de controles compartidos
El sistema SHALL permitir al oficial consultar riesgos, decisiones y acciones relacionadas con un control compartido.

#### Scenario: Falla de control compartido
- **WHEN** se registra la falla de un control vinculado a varios riesgos
- **THEN** el oficial puede consultar los riesgos, decisiones y acciones relacionadas.
