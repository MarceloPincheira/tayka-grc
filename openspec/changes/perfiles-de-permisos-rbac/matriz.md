# Matriz de permisos y perfiles iniciales

[Propuesta](proposal.md) · [Matriz CSV para filtrar por acción o perfil](matriz.csv) · [Reglas de autorización](design.md)

**Propuesta de catálogo, edición 1.** Cada fila del CSV describe una operación de producto y su condición de uso. Los identificadores son propuestas para la implementación. Varias rutas pueden compartir una operación y una ruta puede necesitar más de una.

| Clase | Cantidad | Quién puede ejercerla |
| --- | ---: | --- |
| Configurable | 182 | Una cuenta con el permiso vigente sobre el objeto y las demás condiciones satisfechas. El OSI puede seleccionar estas operaciones en perfiles personalizados o concederlas individualmente. |
| Reservada | 61 | Una autoridad institucional o de recuperación habilitada. El editor de perfiles personalizados excluye estas operaciones. |
| Contextual | 29 | El titular de la cuenta, un participante, un destinatario o una conexión con autorización vigente. La relación determina el objeto y el período. |

**Cómo revisar el CSV.** Filtra por «Sí» en la columna del perfil. Para P01 incluye también las operaciones reservadas. Una celda vacía indica que el perfil por sí solo no concede esa operación. El auditor está limitado a la lectura de su expediente. Las columnas «Requisitos del perfil» y «Condición adicional» separan los permisos que se deben seleccionar juntos de las comprobaciones en cada uso.

## Roles de sistema y administración exclusiva del OSI

Solo la cuenta habilitada con el rol protegido `oficial` puede administrar roles, permisos individuales, perfiles y sus asignaciones. Las facultades de administración quedan fuera del catálogo configurable. De los cuatro roles de sistema, solo `oficial` aparece además como perfil inicial, P01. Esta representación evita duplicar la autoridad.

| Rol de sistema | Responsabilidad | Límite |
| --- | --- | --- |
| Oficial de Seguridad de la Información, OSI (`oficial`) | Mantiene el SGSI y administra roles, permisos, perfiles, asignaciones y campañas. Puede registrar y confirmar una concesión ordinaria a un tercero en dos pasos auditados. | Todo cambio que afecte al OSI o a su rol requiere acuerdo del comité. El beneficiario no decide, verifica ni vota. |
| Administración técnica (`tecnico`) | Directorio, cuentas y recuperación permitida. | Sin catálogo administrativo, borradores, solicitudes para terceros, campañas ni cambios de acceso. Consulta únicamente sus propios permisos. |
| Integrante del comité (`comite`) | Participar, votar y firmar según designación. En accesos vota el asunto concreto relativo al OSI o su rol. | Sin edición, asignaciones, vista previa ni acceso general a campañas. El acuerdo se aplica solo a la propuesta votada. |
| Arranque (`arranque`) | Habilitar al primer OSI cuando la instalación carece de uno. | Temporal y auditado. Se desactiva al finalizar y no habilita la gestión ordinaria de roles. |

La persona que solo lee una política, responde una capacitación o atiende una tarea individual conserva el acceso que proceda de ese encargo. El **auditor externo** se gestiona como lector temporal de una auditoría. La **suplencia** conserva su proceso de designación y término. Ninguna de estas figuras exige una plantilla genérica de acceso a toda la empresa.

## Los seis perfiles iniciales

**P01 · OSI** es el perfil protegido que mantiene el sistema. Su columna identifica 182 operaciones funcionales y 53 reservadas de esta edición. Se validan las condiciones de cada fila, incluida la independencia del revisor. El perfil no confiere por sí solo voto, firma, recuperación de arranque ni actuaciones en nombre de otra persona. Una operación futura requiere revisión expresa.

**P02 a P05** son cuatro plantillas de delegación que el OSI puede asignar o duplicar. No se asignan de forma automática por cargo. Los perfiles especializados se crean cuando se necesitan.

**P06 · Auditor** es un perfil protegido de lectura, asignable solo a una auditoría y por un período definido. P01 y P06 no admiten copia, edición de sus facultades ni combinación entre sí.

- **G** abarca al grupo completo. Debe confirmarse expresamente y alcanza filiales futuras.
- **E** acota la concesión a una empresa. Se recomienda como punto de partida cuando la tarea abarca varios registros.
- **R** limita la concesión a un registro identificado por empresa, tipo e identificador. Cuando sea viable, preferirlo para encargos individuales.
- **GE** o **GER** indican que se elige solo uno de los ámbitos admitidos. Un perfil admite la intersección de los ámbitos de sus permisos. R exige una misma clase de registro raíz. Por ejemplo, los expedientes se acotan por tratamiento y la revisión de dirección por auditoría.

| ID | Perfil inicial | Uso previsto y límites | Ámbito | Permisos |
| --- | --- | --- | --- | --- |
| P01 | **OSI** | Mantiene el SGSI del grupo, administra los accesos, prepara las auditorías y registra y sigue los hallazgos. Sujeto a segregación y acuerdos del comité. | G | 235 |
| P02 | **Dirección** | Consultar resultados agregados e indicadores. Cada detalle exige acceso a su fuente. | GE | 2 |
| P03 | **Responsable de controles** | Evaluar madurez, registrar pruebas de medidas y solicitar evidencias. La revisión de su propia prueba queda excluida. | GE | 6 |
| P04 | **Gestor de riesgos** | Registrar, evaluar y simular riesgos, preparar tratamiento y proponer excepciones. Consultar activos, procesos y controles vinculados exige acceso adicional. | GE | 7 |
| P05 | **Responsable de acciones** | Registrar causa, respaldo y avance hasta el 99 %. Sin cambio de responsable, plazos ni cierre. | GER | 4 |
| P06 | **Auditor** | Solo lectura de la auditoría interna asignada, sus hallazgos y los respaldos liberados, dentro del período autorizado. | R | 1 |

### El mismo expediente visto por dos perfiles

| Operación | P01 · OSI | P06 · Auditor |
| --- | --- | --- |
| Planificar, modificar o cerrar la auditoría | Sí | No |
| Seleccionar lectores, vigencia y respaldos visibles | Sí | No |
| Consultar el expediente, los hallazgos y respaldos autorizados | Sí | Solo los liberados para el encargo |
| Registrar un hallazgo, actualizar su seguimiento o crear una acción | Sí | No |
| Revisar formalmente una prueba o aprobar evidencia | Si cumple las reglas de independencia | No |
| Descargar originales o generar exportaciones | Según la política de cada archivo | No por P06 |
| Modificar datos mediante lotes, API o asistentes | Según los permisos de origen y destino | No |

P06 se limita a la consulta dentro de la auditoría. No abre la biblioteca de documentos, el inventario ni las fichas completas de controles o riesgos vinculados. El OSI registra las observaciones comunicadas por el auditor. El registro automático de la consulta conserva la trazabilidad.

### Cuándo prescindir de una plantilla inicial

| Necesidad | Cómo cubrirla |
| --- | --- |
| Presentar una evidencia, confirmar una lectura o completar un curso | Comprobar el encargo, la versión o el cargo vigente. Se limita el acceso al objeto autorizado. |
| Aportar evidencias fuera del encargo habitual | El OSI puede crear un perfil con `evidence.view` y `evidence.upload`, limitado a una solicitud cuando corresponda. |
| Gestionar inventario, responder cuestionarios o atender incidentes | El OSI selecciona las acciones concretas en un perfil personalizado o concede permisos individuales. Para cuestionarios también se verifica la asignación. |
| Gestionar documentos, cambios, privacidad, capacitación o continuidad | Crear perfiles según la delegación real. Separar redacción y aprobación, ejecución y verificación, y tratamientos y expedientes personales. |
| Dar acceso a un auditor externo | Usar la designación temporal de lectura de la auditoría. P06 queda reservado al trabajo de auditoría interna. |

## Qué incluye cada perfil

La notación `evidence` → view, file representa dos códigos, `evidence.view` y `evidence.file`. Cada acción debe figurar expresamente. Los permisos de edición, aprobación, descarga, exportación, cierre y delegación son independientes.

| Perfil | Selección exacta de operaciones |
| --- | --- |
| P01 | Columna **P01 OSI** del [CSV](matriz.csv). Lista fija de esta edición que se aplica mediante el rol protegido `oficial`. |
| P02 | `dashboard` → view<br>`indicators` → view |
| P03 | `control` → view, assess, test, reuse<br>`evidence` → view, create |
| P04 | `risks` → view, create, update, assess, simulate, treat, exception |
| P05 | `actions` → view, cause, progress, proof |
| P06 | `audits` → view |

### Ejemplos de personalización

| Necesidad | Cómo crear el perfil | Comprobación esperada |
| --- | --- | --- |
| Revisar un respaldo durante un mes | Crear un perfil de revisión con `evidence.view`, `evidence.file` y `evidence.approve`. Solicitar R para la evidencia concreta. | No puede ver otras solicitudes ni prorrogar plazos. Si la segregación está activa, tampoco aprueba su propia entrega. |
| Consultar inventario de una filial | Crear un perfil con `assets.view` y `services.view`. Solicitar E. | Puede abrir activos y servicios de esa filial sin modificar fichas. Para restringirlo a un solo activo, conservar únicamente `assets.view` y pedir R. |
| Conceder prórrogas sin exponer documentos | Seleccionar `evidence.view` y `evidence.extend`. Verificar la autoridad configurada para la solicitud. | La prórroga solo se resuelve si la regla vigente lo permite. La autorización para ver el respaldo se revisa por separado. |
| Descargar una exportación de activos | Combinar `assets.view`, `exchange.export` y `exchange.download` para E. | Se exige lectura de activos de esa empresa, incluso al ejecutar el trabajo y descargar el resultado. |
| Consultar un indicador en una filial y evaluar riesgos en otra | Asignar P02 y P04 por separado, cada uno con su empresa y fechas. | El panel de la primera filial no habilita la evaluación de sus riesgos. La segunda no hereda acceso al panel. |

## Catálogo por área

El [CSV](matriz.csv) detalla en español las operaciones de cada familia. Los requisitos de selección se comprueban de forma transitiva. Por ejemplo, decidir una entrega exige consultar la solicitud y acceder al respaldo. Si falta un permiso, el editor explica la dependencia y pide una selección explícita. La política de negocio comprueba además el objeto, la autoridad, el estado y los vínculos en cada operación.

### Permisos configurables (182)

| Área y recurso | Familia | Ámbito | Acciones | Condición adicional |
| --- | --- | --- | --- | --- |
| Seguimiento · Panel | `dashboard` | GE | `view` | Indicadores y agregados permitidos. Comprobar cada origen antes de mostrar detalle |
| Seguimiento · Indicadores | `indicators` | GE | `view`, `create`, `update`, `measure` | Filtrar el conjunto de mediciones y los datos fuente |
| Seguimiento · Bitácora | `audit_events` | G | `view` | Lectura corporativa de metadatos depurados. Sin archivos de origen |
| Seguimiento · Comunicaciones | `communication` | GE | `view` | Participantes y tema visible. Conservar historial en lectura si se apaga el canal |
| Seguimiento · Comunicaciones | `communication` | GE | `post` | Canal habilitado y tema autorizado |
| Inventario · Activos | `assets` | GER | `view` | Registro de tipo activo |
| Inventario · Activos | `assets` | GE | `create`, `update`, `reassign` | Validar empresa y custodio |
| Inventario · Servicios | `services` | GER | `view` | Registro de tipo servicio |
| Inventario · Servicios | `services` | GE | `create`, `update`, `review`, `reassign` | Validar empresa, proveedor y contrato visibles |
| Inventario · Procesos | `processes` | GER | `view` | Registro de tipo proceso |
| Inventario · Procesos | `processes` | GE | `create`, `update`, `reassign` | Comprobar el responsable |
| Inventario · Contratos | `contracts` | GER | `view` | Registro de tipo contrato |
| Inventario · Contratos | `contracts` | GE | `create`, `update`, `terminate`, `reassign`, `proof` | Comprobar relaciones, vigencia y pendientes |
| Inventario · Integraciones | `integrations` | GER | `view` | Registro de tipo integración |
| Inventario · Integraciones | `integrations` | GE | `create`, `update` | Validar cliente y servicio |
| Inventario · Proveedores | `suppliers` | GE | `view`, `service` | Vínculos válidos en la empresa |
| Inventario · Proveedores | `suppliers` | G | `create`, `update` | La ficha compartida afecta a todo el grupo |
| Inventario · Clientes | `clients` | GE | `view` | Solo relaciones visibles de la empresa |
| Inventario · Clientes | `clients` | G | `create`, `update` | La ficha compartida afecta a todo el grupo |
| Inventario · Inventario transversal | `inventory` | GE | `link` | Exigir edición en ambos extremos y acceso a cada empresa |
| Inventario · Inventario transversal | `inventory` | G | `coding` | Alcance corporativo. Mantener códigos históricos |
| Cumplimiento · Controles | `control` | GER | `view`, `assess`, `owner`, `test`, `review`, `reuse` | Control y cobertura visibles en el alcance |
| Cumplimiento · Controles | `control` | GE | `applicability` | Verificar alcance, vigencia y justificación |
| Cumplimiento · Marcos y alcance | `frameworks` | G | `view`, `catalog`, `import`, `map`, `scope`, `declaration`, `request`, `certify`, `measure` | Catálogo común. Conservar versiones y derechos del material |
| Cumplimiento · Obligaciones | `legal` | GE | `view`, `update` | Aplicación por empresa y trazabilidad de controles asociados |
| Cumplimiento · Benchmarks | `benchmarks` | GE | `view`, `record` | Comprobar activo visible y control relacionado |
| Cumplimiento · Benchmarks | `benchmarks` | G | `import` | Además exige inventario del destino y gestión corporativa del catálogo |
| Documentos · Documentación | `document` | GER | `view`, `history`, `file`, `download`, `export` | Versión y clase permitidas. Aplicar el flujo del tipo documental |
| Documentos · Documentación | `document` | GE | `create` | Solo tipos de elaboración delegable |
| Documentos · Documentación | `document` | GER | `update`, `upload`, `submit`, `review`, `compare`, `transcribe`, `approve`, `publish`, `obsolete` | Solo tipos delegables. Autor, etapa y revisión válidos |
| Documentos · Documentación | `document` | GER | `external_reading` | Verificar versión, elegibilidad y vigencia cuando se produjo la lectura |
| Documentos · Documentación | `document` | GER | `readers`, `schedule` | Verificar elegibilidad de cada participante y reglas de acceso del documento |
| Documentos · Evidencias | `evidence` | GER | `view`, `history`, `file`, `upload`, `approve` | Solicitud, período y estado válidos |
| Documentos · Evidencias | `evidence` | GER | `extend` | Comprobar rol de prórroga configurado y solicitud pendiente. Sin acceso implícito al archivo |
| Documentos · Evidencias | `evidence` | GE | `create`, `schedule`, `assign` | Control visible y aplicable. Validar responsables |
| Riesgos · Riesgos | `risks` | GER | `view`, `update`, `assess`, `simulate`, `treat`, `accept`, `exception` | Escenario y método vigentes. Comprobar cada objeto relacionado |
| Riesgos · Riesgos | `risks` | GE | `create`, `cycle` | Validar orígenes y alcance del ciclo |
| Riesgos · Acciones | `actions` | GE | `create` | Orígenes y responsable autorizados |
| Riesgos · Acciones | `actions` | GER | `view`, `update`, `link`, `cause`, `progress`, `proof`, `file`, `verify`, `close` | Verificar cada origen, plazos y estado |
| Riesgos · Incidentes | `incidents` | GE | `create` | Respetar empresa y activos visibles |
| Riesgos · Incidentes | `incidents` | GER | `view`, `update`, `link`, `lesson`, `close` | Respetar clasificación, participantes y estado |
| Auditoría · Auditorías | `audits` | GE | `create` | Delimitar alcance y fechas. Incompatible con acceso de auditor |
| Auditoría · Auditorías | `audits` | GER | `view` | En P06, solo la auditoría asignada y su contenido liberado durante el período autorizado |
| Auditoría · Auditorías | `audits` | GER | `update`, `finding`, `close` | Comprobar alcance y estado. Incompatible con acceso de auditor |
| Auditoría · Revisión por dirección | `direction` | GER | `view`, `checklist`, `snapshot`, `dossier`, `template`, `report`, `download`, `minutes`, `agreement`, `close` | Registro de auditoría. Respetar el alcance de cada fuente y la versión formalizada |
| Terceros · Debida diligencia | `diligence` | GE | `create` | Validar empresa, destinatario y fuentes de la preparación |
| Terceros · Debida diligencia | `diligence` | GER | `view`, `update`, `assign`, `answer`, `commit` | Responder según asignación y acceso a los respaldos |
| Operaciones · Continuidad | `continuity` | GE | `create` | Verificar proceso o servicio en la empresa |
| Operaciones · Continuidad | `continuity` | GER | `view`, `update`, `plan`, `schedule`, `complete`, `file` | Registro de continuidad y vigencia de sus versiones |
| Operaciones · Capacitación | `training` | GE | `create` | Verificar empresa y convocatoria |
| Operaciones · Capacitación | `training` | GER | `view`, `roster`, `material`, `attendance`, `assess`, `file`, `certificate` | Limitar datos personales a la convocatoria y tarea |
| Operaciones · Cambios | `changes` | GE | `create` | Validar empresa y objetos afectados |
| Operaciones · Cambios | `changes` | GER | `view`, `update`, `approve`, `execute`, `file`, `review`, `close` | Verificar versión, independencia exigida y secuencia de ejecución |
| Privacidad · Tratamientos | `privacy` | GE | `create` | Comprobar empresa y responsable |
| Privacidad · Tratamientos | `privacy` | GER | `view`, `update`, `assess`, `retain`, `dispose`, `proof` | El registro es la actividad de tratamiento |
| Privacidad · Expedientes | `privacy_cases` | GER | `view`, `request`, `respond`, `incident`, `file` | Exigir lectura y facultad sobre cada tratamiento vinculado en la misma empresa |
| Intercambio · Excel | `exchange` | GE | `template`, `preview`, `correct`, `apply`, `revert`, `rejects`, `export`, `download` | Requiere la operación correspondiente en el módulo y la empresa. Los lotes son del titular |
| Intercambio · Incorporación del SGSI | `intake` | GE | `view`, `upload`, `download`, `review`, `apply`, `revert` | Validar fuentes, autorización del módulo de destino y aprobación humana antes de aplicar |

### Operaciones reservadas (61)

| Área y recurso | Familia | Ámbito | Acciones | Condición adicional |
| --- | --- | --- | --- | --- |
| Administración · Arranque | `bootstrap` | G | `initialize`, `finish` | Solo instalación inicial sin OSI habilitado. Registrar inicio y fin |
| Administración · Recuperación | `recovery` | G | `recover` | Solo recuperación excepcional sin OSI habilitado, con justificación y bitácora |
| Administración · Directorio | `directory` | G | `view`, `group`, `company`, `person`, `transfer`, `terminate` | Técnico u OSI. La baja laboral revoca todo el acceso automáticamente |
| Administración · Organización | `organization` | G | `logo`, `catalog`, `assign`, `raci` | Solo OSI habilitado |
| Administración · Cuentas | `accounts` | G | `create`, `disable`, `reset` | Técnico u OSI. Soporte sin administrar privilegios. Respetar las cuentas protegidas |
| Administración · Cuentas | `accounts` | G | `review` | OSI distinto del afectado |
| Administración · Perfiles | `profiles` | G | `view`, `create`, `copy`, `update`, `preview` | Solo OSI habilitado. Vista previa limitada a metadatos de acceso |
| Administración · Perfiles | `profiles` | G | `publish`, `retire` | Solo OSI habilitado. Sin efecto retroactivo |
| Administración · Concesiones | `grants` | G | `view`, `request`, `request_revoke` | Solo OSI habilitado. Roles, permisos individuales y perfiles. Sin autoaprobación |
| Administración · Concesiones | `grants` | G | `decide`, `verify`, `revoke` | Solo OSI habilitado ajeno al beneficio. El comité debe acordar los cambios que afecten al OSI |
| Gobierno · Comité | `committee` | G | `officer` | Voto sobre propuesta exacta del OSI con quórum y exclusión del interesado. Sin administración de accesos |
| Administración · Recertificación | `campaigns` | G | `create` | Solo OSI habilitado |
| Administración · Recertificación | `campaigns` | G | `review` | Solo OSI habilitado para terceros. Los accesos del OSI requieren acuerdo del comité en su propio circuito |
| Seguimiento · Comunicaciones | `communication` | GE | `configure`, `private` | Oficial. Revalidar destinatarios y tema |
| Documentos · Documentación | `document` | GE | `prepare`, `policy`, `distribute`, `rules`, `templates` | Oficial. Validar tipo y versión |
| Documentos · Evidencias | `evidence` | GE | `rules`, `follow` | Oficial |
| Riesgos · Riesgos | `risks` | GER | `compensate` | Oficial con acceso a la decisión y al control |
| Riesgos · Acciones | `actions` | GER | `escalate` | Oficial. Destinatario con acceso y acción vencida |
| Auditoría · Auditorías | `audits` | GER | `readers` | Solo OSI. Cuenta individual compatible y período acotado |
| Auditoría · Revisión por dirección | `direction` | GER | `committee` | Oficial. Exigir acta y acuerdo aplicables |
| Terceros · Debida diligencia | `diligence` | GER | `review`, `library`, `disclosure`, `package` | Oficial. Verificar vigencia, clasificación, autorizaciones y destinatario |
| Gobierno · Comité | `committee` | G | `configure`, `agenda`, `minutes`, `formalize` | Oficial. Aplicar las reglas por asunto y versión |
| Gobierno · Comité | `committee` | G | `view`, `vote`, `sign` | Integrante habilitado. Exigir participación, plazo e independencia cuando corresponda |
| Gobierno · Suplencia | `substitution` | G | `schedule`, `revoke` | Oficial titular. Limitar facultades, elegibilidad y período |
| Gobierno · Suplencia | `substitution` | G | `emergency` | Comité con unanimidad según las reglas vigentes |
| Intercambio · Asistencia local | `assistance` | G | `configure` | Oficial. Clasificación y motores admitidos |

### Operaciones contextuales (29)

| Área y recurso | Familia | Ámbito | Acciones | Condición adicional |
| --- | --- | --- | --- | --- |
| Cuenta y trabajo · Espacio personal | `self` | Propio | `profile`, `credentials`, `access`, `inbox`, `work`, `search`, `connections` | Cuenta habilitada y autenticación exigida en el paso |
| Documentos · Lectura asignada | `reading` | Relación | `view`, `acknowledge`, `proof` | Lector autorizado de la versión vigente y distribuida |
| Documentos · Encargo de evidencia | `submission` | Relación | `submit`, `request` | Titular o cargo vigente en la empresa y solicitud. Solo sus entregas |
| Auditoría · Auditor externo | `external` | Relación | `view`, `dossier` | Solo persona designada durante la auditoría y contenido liberado |
| Terceros · Entrega | `delivery` | Relación | `download`, `confirm` | Remitente designado u oficial habilitado para descarga. Solo el remitente confirma tras descargar |
| Operaciones · Participante | `participant` | Relación | `read`, `answer`, `certificate` | Asignación individual con versión válida |
| Gobierno · Suplente | `delegate` | Relación | `use` | Delegación aprobada, titular y suplente habilitados. Solo facultades delegadas en cinco familias permitidas |
| Intercambio · Asistencia local | `local` | Relación | `use`, `share`, `propose`, `confirm` | Reglas vigentes, clasificación permitida, permiso de origen y confirmación de cada escritura |
| Intercambio · MCP de solo lectura | `mcp` | Relación | `controls`, `maturity`, `risks`, `documents`, `evidence` | Proveedor permitido, consentimiento, token y acceso vigente. Solo campos publicados |

## Límites de la matriz

- Una plantilla agrupa facultades de trabajo frecuentes. Los encargos, datos de origen y destinos vinculados se autorizan por separado en su ámbito. Por ejemplo, P04 exige autorización adicional sobre el activo o proceso de origen.
- En la migración, conservar la semántica comprobada de las concesiones compatibles. Aislar los conflictos de escritura de auditoría y retirar la gestión de accesos a quienes carezcan del rol OSI. Las nuevas combinaciones se rigen por este catálogo. La [estrategia de transición](design.md) exige comparar ambos resultados antes de activar cada módulo.
- Las familias exclusivas de gobierno y los permisos técnicos de instalación jamás se añaden a un perfil personalizado por nombre, copia o importación. El catálogo omite la gestión operativa de guardias, retirada del alcance. Los registros históricos siguen sujetos a su política de consulta.
