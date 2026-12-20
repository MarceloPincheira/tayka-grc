# Spec Delta

## Purpose

Documentar decisiones del comité y delegaciones del oficial conservando las reglas de votación y el contexto histórico.

## ADDED Requirements

### Requirement: Agenda y acuerdos
El sistema SHALL proponer una agenda editable con acuerdos pendientes, avances y asuntos que requieren decisión, y permitir elevar riesgos, hallazgos o controles.

#### Scenario: Asunto postergado
- **WHEN** un asunto se posterga en una sesión
- **THEN** pasa a la próxima agenda y se conserva su origen.

### Requirement: Votación y actas
El sistema SHALL admitir quórum y mayoría configurables por tipo de acuerdo, votaciones urgentes en bandeja con plazo y registro de votos, resultados y acuerdos.

#### Scenario: Voto urgente
- **WHEN** finaliza una votación urgente fuera de sesión
- **THEN** se conserva el resultado y queda disponible para la próxima acta.

#### Scenario: Acta oficializada
- **WHEN** las personas configuradas revisan y firman la misma versión de un acta y esta se oficializa
- **THEN** el acta conserva asistencia, deliberaciones, votos y acuerdos, queda en solo lectura y sus correcciones se registran mediante enmiendas.

#### Scenario: Seguimiento de acuerdo
- **WHEN** un acuerdo requiere seguimiento
- **THEN** puede generar tareas vinculadas al acuerdo y al registro que lo originó.

#### Scenario: Decisión sobre un riesgo
- **WHEN** el comité decide sobre un riesgo
- **THEN** se conserva su estado al decidir y puede compararse con el estado actual y las acciones pendientes.

### Requirement: Suplencia programada
El sistema SHALL permitir al oficial designar suplente con cuenta propia, permisos y período, y retirar los permisos delegados al finalizar.

#### Scenario: Final de suplencia
- **WHEN** termina la suplencia programada
- **THEN** se retiran los permisos delegados y el titular recibe un informe de acciones, decisiones y pendientes.

### Requirement: Suplencia de emergencia
El sistema SHALL exigir unanimidad del comité para activar un suplente previamente registrado, sus permisos y duración; el oficial impedido no participa en el cómputo.

#### Scenario: Oficial impedido
- **WHEN** el oficial integrante del comité está impedido y se vota una suplencia de emergencia
- **THEN** se excluye al oficial del cómputo y se registran los votos y el resultado conforme a la unanimidad exigida.

#### Scenario: Candidato integrante del comité
- **WHEN** el candidato a suplente integra el comité y aún no se ha acordado cómo computar su voto
- **THEN** no se resuelve automáticamente su cómputo y el caso requiere la decisión pendiente, manteniendo la exigencia de unanimidad.
