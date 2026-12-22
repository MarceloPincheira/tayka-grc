# Spec Delta

## Purpose

Planificar la concientización del grupo y acreditar la participación y el aprendizaje en cada empresa.

## ADDED Requirements

### Requirement: 7.2.1 Plan anual y campañas
Tayka GRC SHALL organizar un plan anual de capacitación con campañas por empresa, área o cargo, objetivos, responsables, fechas, materiales versionados y criterios de aprobación.

#### Scenario: Destinatarios coincidentes
- **WHEN** una persona está incluida por área y por cargo en la misma campaña de una empresa
- **THEN** recibe una única asignación con el material y el plazo de esa campaña.

#### Scenario: Ampliación del alcance sin permiso
- **WHEN** el responsable intenta incluir una filial del grupo fuera de su autorización
- **THEN** se rechaza la modificación sin crear asignaciones ni revelar su nómina.

### Requirement: 7.2.2 Asistencia y evaluaciones
Tayka GRC SHALL registrar por participante y campaña la asistencia, las evidencias y cada intento de evaluación con fecha, material utilizado, puntaje y resultado según el criterio de la campaña.

#### Scenario: Nuevo intento
- **WHEN** una persona aprueba después de un intento insuficiente
- **THEN** el seguimiento muestra la aprobación y conserva ambos resultados con sus fechas.

#### Scenario: Lectura sin evaluación
- **WHEN** una persona confirma la lectura del material y todavía no rinde la evaluación exigida
- **THEN** la evaluación sigue pendiente y la lectura por sí sola no acredita asistencia ni aprobación.

### Requirement: 7.2.3 Certificados de capacitación
Tayka GRC SHALL emitir certificados solo cuando se cumplan las condiciones de la campaña y controlar el acceso a cada certificado y su evidencia.

#### Scenario: Acreditación individual
- **WHEN** una persona cumple los requisitos de asistencia y evaluación de su campaña
- **THEN** puede descargar el certificado que identifica participante, empresa, campaña y fecha de aprobación.

#### Scenario: Certificado ajeno
- **WHEN** un participante sin permiso de consulta individual solicita el certificado de otra persona de la misma campaña
- **THEN** se deniega la descarga sin revelar el resultado ajeno.

### Requirement: 7.2.4 Indicadores y seguimiento
Tayka GRC SHALL mostrar por campaña y empresa los convocados, asistentes, aprobados, pendientes y vencidos, con totales del grupo limitados al alcance autorizado.

#### Scenario: Seguimiento al vencer el plazo
- **WHEN** de diez convocados, ocho asistieron y seis de ellos aprobaron una campaña que exige ambas condiciones
- **THEN** al vencer el plazo se muestran ocho asistentes, seis aprobados y cuatro pendientes vencidos, con acceso al detalle según permiso.

#### Scenario: Consulta parcial del grupo
- **WHEN** quien consulta el plan solo tiene acceso a una filial
- **THEN** los conteos excluyen a las demás empresas y no permiten deducir sus resultados por diferencia.
