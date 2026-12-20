# Spec Delta

## Purpose

Gestionar las personas, la estructura organizacional y los accesos del SGSI del grupo con historia y límites explícitos.

## ADDED Requirements

### Requirement: Personas, cuentas y asignaciones
El sistema SHALL mantener fichas de personas separadas de las cuentas y mantener tres catálogos independientes de áreas, cargos y funciones. Cada asignación SHALL identificar la persona, la empresa, las entradas de los tres catálogos y su vigencia, conservando la historia.

#### Scenario: Cambio de titular por empresa
- **WHEN** se reemplaza al titular de una función en una empresa
- **THEN** se conserva la asignación anterior con su fecha de término y la nueva con su fecha de inicio, sin alterar otras empresas ni el catálogo de cargos.

#### Scenario: Cambio de filial
- **WHEN** una persona continúa trabajando en el grupo y cambia de filial o cargo
- **THEN** conserva su cuenta y se revisan y ajustan sus asignaciones y permisos sin perder la historia.

#### Scenario: Desvinculación del grupo
- **WHEN** se registra la desvinculación laboral
- **THEN** se desactiva la cuenta en todo el grupo, se cierran sesiones y se revocan todos los accesos, incluidos permisos temporales y suplencias, conservando autoría e identificando tareas pendientes de reasignación.

### Requirement: Roles y autorización organizacionales
El sistema SHALL conceder permisos por rol organizacional, acción, recurso y alcance vigente; la empresa contratante o un filtro de empresa no SHALL conceder privilegios por sí solos.

#### Scenario: Administración técnica
- **WHEN** una persona administra cuentas y configuración técnica
- **THEN** no obtiene por ese cargo acceso funcional a riesgos o documentos ni puede elevar sus propios permisos.

#### Scenario: Permiso temporal vencido
- **WHEN** un usuario intenta acceder a un recurso después del vencimiento de su autorización
- **THEN** se deniega la operación, incluso si el proceso programado de vencimiento aún no se ha ejecutado.

### Requirement: Autenticación y recuperación
El sistema SHALL exigir autenticación local con segundo factor TOTP en los inicios de sesión, su configuración antes del primer acceso, códigos de recuperación de un solo uso como alternativa y restablecimiento administrativo auditado.

#### Scenario: Primer ingreso
- **WHEN** una cuenta accede por primera vez
- **THEN** debe configurar el segundo factor antes de acceder al sistema.

#### Scenario: Inicio posterior sin segundo factor
- **WHEN** una cuenta ya configurada intenta iniciar sesión sin completar el segundo factor
- **THEN** no se concede acceso al sistema.

### Requirement: Aprobación de privilegios
El sistema SHALL exigir aprobación previa del oficial para permisos funcionales y registrar la decisión; los cambios de privilegios del propio oficial SHALL requerir aprobación del comité. El arranque excepcional se rige por su requisito específico.

#### Scenario: Concesión funcional no aprobada
- **WHEN** se intenta conceder un permiso funcional sin la aprobación exigida
- **THEN** no se concede el permiso y se registra el resultado correspondiente.

#### Scenario: Cambio de privilegios del oficial
- **WHEN** se solicita un cambio de privilegios del oficial
- **THEN** el comité debe aprobar el cambio y la decisión queda registrada.

### Requirement: Arranque y privilegios excepcionales
El sistema SHALL limitar el superadministrador de arranque a habilitar la instalación y desactivarlo al finalizar; su recuperación SHALL ser excepcional, temporal y auditada.

#### Scenario: Recuperación de arranque
- **WHEN** se habilita excepcionalmente el acceso de arranque
- **THEN** se registra la recuperación y se limita su vigencia.

### Requirement: RACI y guardias
El sistema SHALL relacionar actividades con activos, proveedores y clientes mediante RACI, y conservar titular, suplente y escalamiento por servicio, gravedad y turno.

#### Scenario: Incidente durante un turno
- **WHEN** se registra un incidente
- **THEN** puede identificarse quién estaba de guardia en el momento del incidente.

### Requirement: Verificación de concesión externa
El sistema SHALL conservar pendiente de verificación una solicitud de acceso aprobada externamente hasta confirmar que la concesión se hizo efectiva.

#### Scenario: Aprobación en Slack
- **WHEN** se recibe una aprobación de acceso en Slack sin confirmación de concesión
- **THEN** la solicitud permanece pendiente de verificación y no se presenta como acceso concedido.
