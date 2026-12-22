# Spec Delta

## Purpose

Evaluar, autorizar y revisar cambios tecnológicos u organizacionales según sus efectos en cada empresa.

## ADDED Requirements

### Requirement: 7.3.1 Solicitud y análisis de impacto
Tayka GRC SHALL registrar el tipo de cambio, motivo, alcance, empresa, cargo responsable, riesgos, impactos y medidas previstas sobre los procesos, personas, servicios, activos y controles afectados.

#### Scenario: Reorganización de un área
- **WHEN** se propone trasladar una función de un cargo a otro
- **THEN** la solicitud identifica los procesos y controles afectados y permite evaluar los riesgos antes de modificar las responsabilidades vigentes.

#### Scenario: Dependencia fuera del alcance
- **WHEN** se intenta incluir un activo de otra empresa sin autorización sobre ese registro
- **THEN** se rechaza el vínculo sin revelar los datos del activo.

### Requirement: 7.3.2 Autorización por versión y empresa
Tayka GRC SHALL someter a autorización el análisis de riesgos e impactos y los planes de ejecución y reversión con pasos, responsables, fechas y criterios para revertir. Cada decisión conserva versión, empresa, autor, fecha y motivo.

#### Scenario: Cambio tecnológico compartido
- **WHEN** dos filiales evalúan la misma actualización y solo una obtiene todas las autorizaciones exigidas
- **THEN** únicamente esa filial puede registrar el inicio de la ejecución de la versión aprobada.

#### Scenario: Revisión del alcance aprobado
- **WHEN** se amplía el alcance o se modifica el plan de reversión después de la aprobación
- **THEN** se conserva la decisión anterior y se impide iniciar la nueva versión hasta obtener las autorizaciones correspondientes.

### Requirement: 7.3.3 Ejecución, reversión y revisión posterior
Tayka GRC SHALL registrar quién realizó cada paso, cuándo, con qué resultado y evidencia, y exigir una revisión posterior que contraste el resultado con el objetivo y documente desviaciones y acciones pendientes.

#### Scenario: Reversión de una actualización
- **WHEN** se alcanza un criterio de reversión y el responsable registra la restauración del servicio
- **THEN** se conservan la ejecución inicial, el motivo, los pasos y la evidencia de reversión para su revisión posterior.

#### Scenario: Cierre tras la revisión
- **WHEN** la persona autorizada registra la revisión con su conclusión y las acciones de seguimiento
- **THEN** puede cerrar el cambio conservando el resultado de ejecución y los vínculos con las acciones abiertas.

#### Scenario: Cierre prematuro
- **WHEN** se intenta cerrar un cambio ejecutado o revertido sin evidencia o sin revisión posterior
- **THEN** se rechaza el cierre y se indican los requisitos pendientes.
