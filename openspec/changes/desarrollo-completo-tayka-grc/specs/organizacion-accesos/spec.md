# Spec Delta

## Purpose

Gestionar las personas, la estructura organizacional y los accesos del SGSI del grupo con historia y límites explícitos.

## ADDED Requirements

### Requirement: Perfil de la cuenta autenticada
El sistema SHALL permitir que cada cuenta con sesión y segundo factor vigentes administre su nombre visible, foto privada y contraseña, sin modificar la ficha personal, el correo de acceso o los permisos.

#### Scenario: Foto personal
- **WHEN** el titular confirma una foto JPEG o PNG válida
- **THEN** se guarda una miniatura privada recodificada y puede sustituirla o eliminarla desde su perfil.

#### Scenario: Cambiar credenciales
- **WHEN** se comprueban la contraseña actual y la confirmación de una contraseña nueva válida
- **THEN** se renueva la sesión actual, se revocan las demás y se conservan el segundo factor y los códigos de recuperación pendientes.

#### Scenario: Rechazar una modificación ajena
- **WHEN** alguien proporciona la identidad de otra cuenta para cambiar el perfil
- **THEN** se rechaza la solicitud y los datos de ambas cuentas se conservan.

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

### Requirement: RACI por cargo
El sistema SHALL relacionar actividades con activos, proveedores y clientes mediante los cargos que ejecutan, responden por el resultado, se consultan y se informan.

#### Scenario: Cambio de titular
- **WHEN** cambia el titular de un cargo asignado en la matriz
- **THEN** la actividad conserva el cargo y la historia de sus responsabilidades.

### Requirement: Retirada de la gestión de guardias
El sistema SHALL mantener fuera del SGSI los turnos y su escalamiento operativo, conservando los registros históricos y su bitácora.

#### Scenario: Acceso anterior
- **WHEN** el oficial usa un enlace antiguo a Guardias
- **THEN** llega al directorio y las rutas de alta y relevo permanecen retiradas.

#### Scenario: Turno preexistente
- **WHEN** existe un turno para el servicio y la hora de un incidente
- **THEN** el incidente se registra sin resolver el turno ni copiar sus contactos y el turno queda fuera de los pendientes de reasignación.

### Requirement: Verificación de concesión externa
El sistema SHALL conservar pendiente de verificación una solicitud de acceso aprobada externamente hasta confirmar que la concesión se hizo efectiva.

#### Scenario: Aprobación en Slack
- **WHEN** se recibe una aprobación de acceso en Slack sin confirmación de concesión
- **THEN** la solicitud permanece pendiente de verificación y no se presenta como acceso concedido.
