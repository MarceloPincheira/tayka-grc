# Spec Delta

## Purpose

Coordinar avisos y comunicaciones del SGSI y permitir búsquedas que respeten el acceso de cada usuario.

## ADDED Requirements

### Requirement: Bandeja interna
El sistema SHALL mantener una bandeja interna para avisos, solicitudes, votos y aprobaciones sin depender de un servidor de correo.

#### Scenario: Solicitud para un responsable
- **WHEN** una persona recibe una solicitud o un voto urgente
- **THEN** puede consultarlo en su bandeja conforme a sus permisos y plazo.

#### Scenario: Consultar notificaciones recientes
- **WHEN** se abre la campana de notificaciones
- **THEN** se muestran hasta tres avisos visibles, del más reciente al más antiguo, el total sin leer y un enlace a la bandeja, conservando el estado de lectura.

#### Scenario: Abrir un aviso
- **WHEN** se pulsa un aviso en la campana, el resumen o la bandeja
- **THEN** se revalida el acceso, se registra una única lectura y se abre su destino interno o la bandeja.

#### Scenario: Cambia el permiso
- **WHEN** el aviso deja de ser visible antes de abrirlo
- **THEN** se rechaza la apertura sin marcarlo como leído ni revelar el destino.

### Requirement: Canales por empresa
El sistema SHALL permitir que el oficial configure chat, Slack, ambos o ninguno por empresa, y vincular hilos internos a solicitudes, controles, riesgos o hallazgos.

#### Scenario: Chat desactivado
- **WHEN** se desactiva el chat de una empresa
- **THEN** su historial permanece en solo lectura para las personas autorizadas.

#### Scenario: Enlace de Slack
- **WHEN** se vincula un enlace de Slack a un compromiso
- **THEN** el enlace puede respaldar el compromiso y su recordatorio sin sustituir la verificación de concesiones de acceso.

### Requirement: Notas privadas del oficial
El sistema SHALL mantener las notas privadas del oficial fuera del chat compartido y de Slack, conservando su autoría.

#### Scenario: Consulta del canal compartido
- **WHEN** se consulta un hilo compartido
- **THEN** las notas privadas del oficial no aparecen en él.

### Requirement: Búsqueda autorizada
El sistema SHALL admitir búsqueda por coincidencias aproximadas y aplicar permisos y alcance a todos los resultados.

#### Scenario: Resultado restringido
- **WHEN** una búsqueda coincide con un registro fuera del alcance autorizado del usuario
- **THEN** el registro no se presenta entre sus resultados.
