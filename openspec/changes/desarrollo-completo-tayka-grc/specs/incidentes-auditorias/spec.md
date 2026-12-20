# Spec Delta

## Purpose

Registrar incidentes y auditorías con sus hallazgos, evidencias, acciones y límites de acceso por función.

## ADDED Requirements

### Requirement: Incidentes relacionados
El sistema SHALL vincular incidentes con riesgos afectados, respaldo de lo ocurrido y medidas de respuesta o corrección.

#### Scenario: Seguimiento de un incidente
- **WHEN** una persona autorizada consulta un incidente
- **THEN** puede seguir sus riesgos, evidencias y acciones relacionadas.

### Requirement: Auditorías y hallazgos
El sistema SHALL relacionar auditorías, hallazgos, no conformidades, evidencias y acciones, aplicando acceso conforme a la función y alcance de cada persona.

#### Scenario: Acción desde un hallazgo
- **WHEN** se crea una acción para un hallazgo sin riesgo asociado
- **THEN** la acción conserva su origen y puede vincularse posteriormente a riesgos u otros registros.

### Requirement: Acceso de auditor de certificación
El sistema SHALL permitir una autorización individual de solo lectura al auditor externo de certificación, limitada a los registros y período autorizados.

#### Scenario: Auditoría vencida
- **WHEN** termina el período de acceso de un auditor externo
- **THEN** se deniega el acceso aunque la firma preste otros servicios a la organización.

#### Scenario: Acceso durante la auditoría
- **WHEN** el auditor intenta modificar un registro o leer uno fuera del alcance autorizado durante su período vigente
- **THEN** se deniega la operación.

#### Scenario: Otro integrante de la firma
- **WHEN** una persona de la misma firma no ha recibido autorización individual
- **THEN** la autorización del auditor designado no le concede acceso.

#### Scenario: Consultor de preparación
- **WHEN** un proveedor prepara una auditoría externa
- **THEN** su condición no concede una cuenta ni acceso al GRC.
