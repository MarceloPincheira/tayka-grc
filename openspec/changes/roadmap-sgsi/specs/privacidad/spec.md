# Spec Delta

## Purpose

Identificar cómo trata los datos personales cada empresa y dar seguimiento a sus decisiones, solicitudes e incidentes de privacidad.

## ADDED Requirements

### Requirement: 7.4.1 Registro de tratamientos
Tayka GRC SHALL mantener por empresa un registro de tratamientos de datos personales con responsable, categorías de titulares y datos, finalidades, base de legitimación por finalidad, encargados y terceros destinatarios.

#### Scenario: Encargado común al grupo
- **WHEN** dos filiales usan al mismo proveedor como encargado para fines distintos
- **THEN** cada tratamiento vincula la ficha común y conserva por separado finalidad, base, categorías de datos y vigencia de la relación.

#### Scenario: Acceso limitado al proveedor
- **WHEN** una persona con acceso al proveedor carece de permiso sobre el tratamiento
- **THEN** la ficha común omite los datos del tratamiento y se deniega su consulta directa.

### Requirement: 7.4.2 Evaluaciones de impacto en la privacidad
Tayka GRC SHALL vincular cada evaluación a la versión del tratamiento analizada y conservar riesgos para los titulares, medidas, responsables, riesgo residual y decisión motivada con autor y fecha.

#### Scenario: Cambio de finalidad
- **WHEN** se registra una nueva finalidad después de evaluar el tratamiento
- **THEN** la evaluación anterior conserva su alcance y la nueva finalidad queda pendiente de revisión.

#### Scenario: Decisión sin atribuciones
- **WHEN** una persona con permiso solo de consulta intenta aceptar el riesgo residual
- **THEN** se deniega la operación y se mantiene la decisión vigente.

### Requirement: 7.4.3 Ejercicio de derechos de los titulares
Tayka GRC SHALL tramitar en expedientes restringidos las solicitudes de titulares con empresa, derecho solicitado, tratamientos afectados, recepción, responsable, plazo, estado y evidencia de respuesta.

#### Scenario: Resolución de una solicitud
- **WHEN** el responsable registra la respuesta y su entrega
- **THEN** el expediente conserva la resolución, su fundamento, la fecha y el respaldo para contrastarlos con el plazo asignado.

#### Scenario: Solicitud vencida
- **WHEN** transcurre el plazo sin respuesta registrada
- **THEN** el expediente sigue abierto y figura como vencido para quienes pueden gestionarlo.

#### Scenario: Acceso al tratamiento sin acceso al expediente
- **WHEN** quien consulta el tratamiento intenta abrir una solicitud restringida
- **THEN** se deniega la consulta y la descarga sin exponer la identidad del titular ni la respuesta.

### Requirement: 7.4.4 Conservación de datos
Tayka GRC SHALL registrar por tratamiento y categoría de datos el inicio del cómputo, el plazo de conservación, la disposición prevista y la evidencia de la decisión adoptada al vencimiento.

#### Scenario: Revisión de una categoría vencida
- **WHEN** vence el plazo de una categoría
- **THEN** se identifica la revisión pendiente y el responsable puede documentar la disposición realizada o justificar una extensión con nueva fecha.

#### Scenario: Vencimiento sin constancia
- **WHEN** falta evidencia de la eliminación prevista
- **THEN** el sistema impide marcarla como realizada y conserva el seguimiento pendiente.

### Requirement: 7.4.5 Incidentes de privacidad
Tayka GRC SHALL vincular los tratamientos afectados a incidentes del SGSI y registrar por empresa las categorías de datos comprometidas, el impacto sobre los titulares, las medidas y las decisiones de notificación con sus fundamentos y evidencias.

#### Scenario: Un incidente afecta a varios tratamientos
- **WHEN** se vinculan dos tratamientos al mismo incidente
- **THEN** ambos remiten al registro original y permiten seguir sus acciones sin duplicar el incidente en los indicadores.

#### Scenario: Acceso limitado al incidente
- **WHEN** una persona puede consultar el incidente pero carece de autorización sobre su expediente de privacidad
- **THEN** se ocultan los datos restringidos y se deniega la descarga de sus evidencias.
