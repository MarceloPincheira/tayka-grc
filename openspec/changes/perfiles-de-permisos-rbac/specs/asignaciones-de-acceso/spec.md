## Purpose

Reservar al OSI la gestión de accesos del grupo y vincular cada autorización al ámbito, vigencia y decisión que la justifican.

## ADDED Requirements

### Requirement: Administración exclusiva del OSI
El sistema SHALL comprobar el rol protegido `oficial` y su vigencia en cada consulta administrativa, solicitud, alta, cambio, verificación y revocación de roles, perfiles o permisos individuales. Ningún perfil personalizado ni suplencia SHALL conceder esta administración.

#### Scenario: Soporte técnico y privilegios
- **WHEN** un técnico gestiona una cuenta o consulta sus propios accesos
- **THEN** mantiene el soporte permitido y solo obtiene el detalle de sus propias concesiones
- **AND** no puede tramitar accesos para otros, elegir roles al crear una cuenta, abrir campañas ni modificar asignaciones por peticiones directas

#### Scenario: Pérdida de la autoridad
- **WHEN** el rol de OSI deja de estar vigente con un formulario administrativo abierto
- **THEN** el servidor rechaza la siguiente operación, sin conservar autoridad por sesión, caché o enlace anterior

### Requirement: Alcance explícito
Cada solicitud de perfil funcional SHALL identificar beneficiario, versión publicada, ámbito, motivo, inicio y término o vigencia indefinida explícita cuando se admita. La interfaz SHALL comenzar sin rol, perfil ni ámbito elegidos. Los alcances aplicables son grupo, empresa o registro de un tipo y una empresa determinados. P01 se tramita como rol de grupo y P06 exige registro y término.

#### Scenario: Empresa y registro
- **WHEN** se solicita acceso para dos empresas
- **THEN** se preparan dos asignaciones independientes y cada una requiere su propia decisión
- **AND** indicar un registro exige que exista, sea del tipo y empresa indicados y sea compatible con todos los permisos del perfil

#### Scenario: Grupo y límites
- **WHEN** se solicita el grupo completo
- **THEN** se advierte que abarca filiales presentes y futuras y se exige confirmación explícita
- **AND** un ámbito vacío, una creación limitada a un registro o una referencia inválida se rechazan sin ampliar el alcance

#### Scenario: Permiso individual nuevo
- **WHEN** se solicita una concesión individual por la interfaz o directamente al servidor
- **THEN** se exige una operación configurable concreta, sus requisitos, la misma aprobación y un ámbito compatible
- **AND** se rechazan los comodines heredados y el permiso dependiente deja de surtir efecto si pierde un requisito

### Requirement: Decisión y comprobación
El OSI SHALL iniciar los cambios de acceso y decidir sobre los accesos ordinarios de terceros. Cambiar los privilegios de un OSI o su rol SHALL requerir acuerdo del comité. La persona beneficiaria SHALL quedar excluida de su aprobación, verificación y voto.

#### Scenario: Autorización ordinaria
- **WHEN** el OSI solicita una versión vigente, un permiso o un rol ordinario para otra persona y confirma su decisión
- **THEN** quedan registrados solicitud y decisión como pasos distintos, con una nueva comprobación de cuenta, versión, ámbito, incompatibilidades y fechas
- **AND** si la concesión depende de confirmación externa sigue sin efecto hasta que un OSI habilitado y ajeno al beneficio la verifique

#### Scenario: Decisión sobre el OSI
- **WHEN** el OSI propone otorgar o retirar P01 o modificar cualquier privilegio de un OSI
- **THEN** se exige acuerdo registrado sobre la propuesta exacta, sin voto del beneficiario y sin efecto en ausencia de quórum
- **AND** el comité solo recibe el asunto correspondiente y el sistema aplica el resultado sin darle acceso al catálogo, las campañas ni las asignaciones generales
- **AND** la decisión no crea una segunda concesión de P01 independiente del rol protegido

#### Scenario: Intento de autoelevación o de sustitución
- **WHEN** el beneficiario intenta aprobar, verificar o votar su acceso o se modifica la propuesta después de someterla a decisión
- **THEN** el intento se rechaza y cualquier modificación de la propuesta exige una solicitud nueva

#### Scenario: Sustituir una asignación
- **WHEN** llega el inicio de un reemplazo aprobado
- **THEN** la versión anterior deja de conceder en el mismo instante en que entra en vigor la nueva, sin duplicar altas por reintentos
- **AND** si falla una condición, se conserva la vigencia original sin prorrogarla ni resucitar una asignación revocada

### Requirement: Lectura de auditoría
El OSI SHALL asignar P06 solo a una cuenta individual compatible, para una auditoría identificada y con fechas dentro de su período. El sistema SHALL impedir en ambas direcciones combinar la lectura de auditoría con facultades de escritura, administración, suplencias o encargos incompatibles durante el mismo intervalo.

#### Scenario: Asignación de auditor
- **WHEN** el OSI configura P06 y elige una cuenta y un expediente
- **THEN** se rechazan un alcance de empresa o grupo, un fin abierto y fechas que excedan la auditoría
- **AND** la autorización externa de certificación conserva su propio trámite temporal y no recibe perfiles internos

#### Scenario: Cruce de autorizaciones
- **WHEN** se intenta combinar P06 con P01, P05, un permiso individual de escritura, una suplencia u otra fuente incompatible vigente, pendiente o programada con fechas solapadas
- **THEN** se rechaza el cambio en cualquier orden y se informa al OSI de la incompatibilidad sin revocar silenciosamente accesos existentes
- **AND** si aparece un conflicto durante la vigencia, se bloquea la combinación y se requiere revisión sin permitir escrituras

### Requirement: Cese y recertificación
El sistema SHALL reconocer los permisos únicamente desde el inicio inclusive hasta el fin exclusivo en UTC. Solo el OSI SHALL administrar campañas. El sistema SHALL registrar versión y alcance, diferenciar cada vía de concesión y comprobar el resultado efectivo.

#### Scenario: Vencimiento y baja
- **WHEN** se alcanza el final, se revoca la asignación o se desactiva la cuenta
- **THEN** esa vía deja de autorizar de inmediato, sin depender de una tarea programada
- **AND** una baja laboral cancela además accesos pendientes, programados, sesiones y suplencias de todo el grupo y conserva autoría

#### Scenario: Traslado
- **WHEN** cambia la empresa contratante, el cargo o la matriz de responsabilidades
- **THEN** se solicita revisar los permisos y se reevalúan las relaciones vigentes sin clonar perfiles ni ampliar la autorización a otra empresa

#### Scenario: Persistencia por otra vía
- **WHEN** se revoca un perfil y un permiso individual o una segunda asignación conserva la misma facultad
- **THEN** se identifica el origen restante y la campaña no declara eliminado el acceso efectivo
- **AND** se impide revisar el acceso propio y la revisión de los accesos del OSI se remite al comité como asunto independiente

### Requirement: Custodia de la administración
El sistema SHALL preservar las restricciones de recuperación de cuentas, arranque, acceso temporal de auditoría y suplencia ante cualquier asignación de perfil.

#### Scenario: Cuenta protegida
- **WHEN** una cuenta tiene una asignación pendiente, programada o vigente
- **THEN** queda excluida del restablecimiento técnico restringido y de la incorporación como auditor externo
- **AND** una cuenta de auditor externo o de arranque tampoco puede recibir perfiles internos

#### Scenario: Instalación y recuperación
- **WHEN** ya existe un OSI habilitado
- **THEN** la instalación y la consola de recuperación no pueden otorgar roles, perfiles ni permisos adicionales al margen del flujo ordinario
- **AND** si no existe ninguno, solo se permite habilitar el primer OSI o recuperarlo de forma excepcional y auditada

#### Scenario: Continuidad del gobierno
- **WHEN** se intenta retirar por vía ordinaria el último oficial habilitado sin relevo
- **THEN** se exige un relevo antes de confirmar el retiro
- **AND** una baja laboral obligatoria se ejecuta siempre y se señala la necesidad de recuperación excepcional auditada
