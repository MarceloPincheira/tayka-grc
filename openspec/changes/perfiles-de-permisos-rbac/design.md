# Design

## Context

La [propuesta](proposal.md) aplica el [alcance funcional](../../../GRC-alcance-funcional.md) y la [arquitectura](../../../Tayka-GRC-arquitectura.md) a la administración de accesos. Las tres [capacidades](proposal.md#capabilities) amplían la [especificación organizacional en curso](../desarrollo-completo-tayka-grc/specs/organizacion-accesos/spec.md). Se mantienen los roles organizacionales para todo el grupo. El alcance acota el ejercicio de permisos funcionales.

### Punto de partida observado en main, cab937c

| Componente | Comportamiento relevante |
| --- | --- |
| [User](../../../app/Models/User.php) y [AccessPolicy](../../../app/Identity/Policies/AccessPolicy.php) | Spatie mantiene los roles bajo el guard `web`. La política declara 18 recursos y 7 verbos con 43 combinaciones válidas. Al consultar concesiones se acepta también `manage`. El oficial tiene autorización general en `allows`, sujeta a políticas específicas. |
| [Privilege](../../../app/Identity/Actions/Privilege.php) y [PrivilegeRequest](../../../app/Identity/Models/PrivilegeRequest.php) | Decisión, comité, segunda verificación, fechas, revocación y bitácora ya existen. Una concesión funcional puede tener empresa nula para todo el grupo. Los roles son altas o bajas globales. |
| [Accesos](../../../resources/js/Pages/Identity/Access.vue) y [manual de organización](../../../docs/manual/02-organizacion.md) | El formulario parte con el rol de oficial y la acción de alta. Ya existen solicitudes, campañas y consulta de accesos propios. |
| [Scope](../../../app/Workspace/Queries/Scope.php), [navegación](../../../app/Workspace/Queries/NavigationQuery.php) y [debida diligencia](../../../app/Diligence/Queries/DiligenceQuery.php) | Las consultas comprueban permisos y conjuntos de concesiones directamente. Cambiar solo la comprobación de un registro dejaría listas y menús incoherentes. |
| [RecertifyAccess](../../../app/Workspace/Actions/RecertifyAccess.php) | Una campaña toma una instantánea de solicitudes concedidas. Debe poder explicar las versiones y comparar las vías que subsisten después de un retiro. |
| [Accesos administrativos](../../../app/Identity/Queries/PrivilegeQuery.php) y [directorio](../../../app/Identity/Queries/OrganizationQuery.php) | El administrador técnico comparte hoy una comprobación administrativa con el oficial. El [controlador de privilegios](../../../app/Identity/Http/Controllers/PrivilegeController.php) reutiliza esa comprobación para solicitar accesos. |

## Goals / Non-Goals

**Goals**

- Reconocer al OSI como responsable principal de mantener el SGSI. Reservarle la administración de accesos y garantizar que cualquier auditor solo pueda consultar el expediente autorizado.
- Mantener una definición comprobable por operación y usarla en el servidor tanto en consultas por conjunto como en decisiones individuales.
- Reproducir la decisión que autorizó una cuenta, con la versión exacta y el ámbito que regían entonces.
- Conservar las reglas de negocio que exigen titularidad, participación, separación de funciones, clasificación de datos o aprobación institucional.

**Non-Goals**

- Quedan fuera cambiar los mecanismos de inicio de sesión, rediseñar la jerarquía de empresas, reactivar guardias o crear una nueva plataforma de identidad.
- La administración funcional compone permisos registrados por el producto. Crear acciones de servidor, escribir reglas arbitrarias, anidar perfiles y delegar la administración del catálogo quedan fuera del editor.
- Se mantiene separado el perfil personal, el perfil de entrega a terceros y el perfil de permisos.

## Decisions

### 1. Tres clases de autorización y un catálogo cerrado

La [matriz](matriz.md) distingue las acciones configurables, las reservadas y las contextuales. Para cada código, el producto define etiqueta en español, recurso raíz, operaciones cubiertas, ámbitos, dependencias, política y edición del catálogo. Una prueba de cobertura deberá vincular cada entrada de servidor con una decisión explícita o una excepción técnica documentada. Un código ajeno a esa edición queda denegado. Las reglas institucionales permanecen en las políticas de dominio.

Usar los roles de Spatie para los cuatro roles protegidos. Guardar las versiones de perfiles y sus asignaciones en Identidad. Crear un rol global de Spatie por cada perfil o copiar sus permisos directamente a la cuenta perdería la relación entre empresa, vigencia y aprobación. Los cargos, RACI y funciones ayudan a orientar la solicitud. Solo una regla de negocio expresa puede otorgar acceso por una relación concreta.

**Seis perfiles visibles con tres formas de asignación.** La interfaz los presenta juntos e indica quién los administra, qué permisos incluyen y cómo se asignan.

| Perfil | Fuente de autoridad | Decisión |
| --- | --- | --- |
| P01 · OSI | Rol protegido `oficial` de Spatie | Mostrarlo como perfil de sistema en el catálogo y en Mis accesos. La única forma de otorgarlo o retirarlo es el trámite de rol global. |
| P02 · Dirección, P03 · Responsable de controles, P04 · Gestor de riesgos y P05 · Responsable de acciones | Concesión de versión funcional | El OSI puede asignar estas plantillas de delegación o duplicarlas para adaptarlas. También puede crear perfiles desde cero. |
| P06 · Auditor | Designación de lectura interna con una auditoría y período obligatorios | Bloquear edición y copia del perfil. Mantener por separado el circuito de certificación externa, también de lectura. |

**Responsabilidad del OSI.** P01 sirve desde el primer día para mantener controles, evaluar la madurez, actualizar documentos e inventarios, revisar evidencias, gestionar riesgos, incidentes, acciones, indicadores y auditorías. Las plantillas funcionales permiten repartir trabajo cuando el OSI lo decida. La ausencia de delegación no deja un módulo sin responsable. El sistema respeta segregación, acuerdos y condiciones de datos sensibles aunque el OSI tenga ambas facultades.

La columna P01 de la [matriz detallada](matriz.csv) enumera las 182 operaciones funcionales y las 53 reservadas que corresponden a este rol en la edición propuesta. Verificar cada operación frente al comportamiento de partida. Conservar una lista explícita versionada por el producto. No extender el retorno general de `allows` a nuevos códigos. Las tareas propias, votos, firmas y demás facultades contextuales conservan requisitos independientes. La vista previa identifica los permisos redundantes y qué vías conservaría una cuenta si perdiera el rol.

**Administración exclusiva.** Definir una política específica para RBAC que compruebe el rol `oficial` y la cuenta habilitada. Separarla de `administer()`, que también utiliza el directorio. Aplicarla en [Privilege](../../../app/Identity/Actions/Privilege.php), la consulta, las rutas, el menú y las campañas. Solo el OSI ve las concesiones de terceros, prepara o publica perfiles, solicita altas o bajas, compara, verifica y revoca. Restringir las propiedades Inertia y enlaces de Personas y cuentas incluso al cargar directamente la página. El técnico conserva soporte sin asignación de privilegios. El comité recibe solo los datos del asunto de gobierno que debe resolver. La suplencia de operación nunca transmite el control de accesos.

### 2. Modelo de datos y vigencia

| Entidad propuesta o ampliada | Datos y restricciones |
| --- | --- |
| `permission_profiles` | Identidad estable del catálogo del grupo, clave de plantilla opcional y única, nombre normalizado único, tipo (sistema, plantilla, personalizado o auditoría), autoría, estado y fecha de retiro. Impedir colisiones con roles protegidos y los perfiles iniciales tras normalizar espacios, mayúsculas y acentos. |
| `permission_profile_versions` | Perfil, número único por perfil, nombre y descripción históricos, edición del catálogo, revisión de borrador, autor, publicador y fechas. Un borrador abierto por perfil personalizado. Las versiones publicadas son inmutables. |
| `permission_profile_items` | Par único versión y código configurable vigente en esa edición para plantillas y personalizados. P01 y P06 se definen en el producto, fuera de la edición funcional. Sin comodines. Conservar la definición histórica y deshabilitar en ejecución cualquier operación que se retire por seguridad. |
| `privilege_requests` | Añadir tipo de solicitud, `profile_version_id`, tipo de ámbito, tipo de registro y referencia al permiso anterior en los reemplazos. Mantener actor, cuenta, estado, motivo, comité, verificación, empresa, registro, inicio, fin y revocación. Restringir las combinaciones válidas según tipo y conservar las claves históricas. |
| Lectores de auditoría | Para P06 registrar una designación por cuenta y auditoría en el circuito de acceso, con fin obligatorio y referencia al expediente liberado. Diferenciar la modalidad interna de la externa existente en `audit_readers` y evitar dos fuentes independientes para una misma designación. |
| `access_checks` y bitácora | Conservar versión, códigos y alcance decididos, origen, fechas, revisor, resultado y diferencias efectivas. Los orígenes sin solicitud conservan su referencia de dominio. Guardar identificadores y metadatos mínimos, sin expedientes, archivos, secretos ni contenido de mensajes. |

Validar ámbito **G** con selección y confirmación explícitas, **E** con empresa existente y **R** con la terna empresa, tipo permitido e identificador del objeto en esa empresa. Solo admitir opciones comunes a todos los permisos. Nunca interpretar una empresa omitida como acceso al grupo en una asignación nueva. Calcular la vigencia en UTC en el intervalo `[inicio, fin)`, con fin abierto solo si se solicita explícitamente.

Mostrar P01 y P06 como definiciones protegidas, sin crear usuarios ni duplicar roles o autorizaciones. Las cuatro plantillas funcionales se instalan una vez por clave y edición sin beneficiarios. El OSI puede retirarlas del catálogo local o duplicarlas para personalizarlas. Una actualización ofrece una nueva versión de referencia conservando las ya concedidas. Un perfil propio se edita mediante un borrador de la siguiente versión.

### 3. Flujo desde el editor hasta el uso

```mermaid
flowchart TD
  A["El OSI crea o duplica un perfil funcional"] --> B["Borrador y validación"]
  B --> C["El OSI publica la versión"]
  C --> D["El OSI solicita el cambio para una cuenta"]
  R["Rol protegido o permiso individual"] --> D
  T["Plantilla o versión ya publicada"] --> D
  U["Auditor con expediente y fechas"] --> D
  D --> E{"¿Afecta al OSI o a su rol?"}
  E -->|Sí| F["Acuerdo del comité sin el beneficiario"]
  E -->|No| G["Decisión del oficial para un tercero"]
  F --> H{"¿Aprobada?"}
  G --> H
  H -->|No| I["Rechazo registrado"]
  H -->|Sí| J{"¿Requiere verificación externa?"}
  J -->|Sí| K["Verifica un oficial ajeno al beneficio"]
  J -->|No| L["Concedida según vigencia"]
  K --> L
  L --> M["Comprobar operación, objeto y reglas en cada uso"]
  M --> N["Al vencer o revocar, comprobar qué acceso subsiste"]
```

1. En **Organización → Accesos → Perfiles**, el OSI puede buscar por nombre, permiso, origen y estado. Mostrar versión y número de concesiones activas, programadas y pendientes. P01 muestra **Gestionar rol OSI** y P06 **Autorizar lectura de auditoría**. Ninguno permite copiar o editar.
2. **Nuevo perfil** empieza vacío. **Duplicar** copia solo el contenido de una de las cuatro plantillas funcionales o de una versión personalizada. Mostrar módulos y acciones con texto breve, permisos seleccionados y dependencias. Si falta una, ofrecer agregarla con confirmación. Indicar cómo afecta al alcance. Permitir guardar trabajo incompleto en borrador, rechazar códigos inválidos siempre y validar el conjunto completo al publicar.
3. **Publicar** muestra permisos añadidos y retirados, cambios de alcance posible y cuentas potencialmente afectadas. La versión anterior se cierra a nuevas solicitudes. Volver a presentar las pendientes con una versión elegible. Las concesiones ya aprobadas, incluidas las programadas, conservan su versión. **Retirar** bloquea nuevas altas y permite iniciar retiros o sustituciones independientes.
4. En **Solicitudes**, elegir primero el tipo de concesión, sin valores privilegiados preseleccionados. Para un perfil funcional seleccionar versión, persona y ámbito. Vista previa de lo nuevo, redundante, condicionado o incompatible sin suplantar a nadie. Confirmar cada empresa por separado. Rechazar duplicados exactos con períodos solapados e identificar permisos repetidos por otras vías.
5. Para terceros, el OSI registra la solicitud y puede confirmarla en un segundo paso auditado. Toda modificación que afecte al OSI o a su rol, incluida la retirada, exige acuerdo del comité. El sistema aplica solo la propuesta aprobada. El beneficiario queda excluido del voto, aprobación y verificación. Recalcular el quórum con los integrantes habilitados. Si se exige comprobación externa y falta otro OSI habilitado para verificar, la solicitud continúa pendiente.
6. En **Mis accesos**, explicar permiso, fuente, empresa, vigencia y restricciones. El OSI puede comparar la vista previa con el resultado efectivo. La campaña distingue retirar una concesión de quitar el último acceso. Para un reemplazo, cotejar la decisión con lo que realmente cambió.

Reutilizar la [guía visual](../../../docs/sistema-diseno.md), Tailwind, PrimeVue y [componentes de diseño](../../../resources/js/Design), incluidos `TButton`, `TField`, `TStatus`, `TSortHeader` y `useTableSort`. Conservar posición de desplazamiento y filtros, orden en ambos sentidos, accesibilidad por teclado, foco al volver y lectura en móvil. Mostrar los estados con texto y los errores junto al campo correspondiente.

### 4. Una decisión de servidor por operación y objeto

Identidad expone una consulta reutilizable que conserva **cuenta, origen, versión, operación, empresa, tipo, registro y vigencia** juntos. La política de cada dominio la utiliza tanto para verificar un objeto como para restringir una consulta SQL. El Controller identifica al actor autenticado y recibe la entrada validada por DTO de Spatie Laravel Data. La Action revalida y modifica en transacción. La respuesta Inertia solo incluye los datos y capacidades que requiere la pantalla.

1. Comprobar cuenta habilitada, sesión y segundo factor o contexto autenticado del canal. Rechazar operación desconocida y referencias que no correspondan al tipo o empresa. Obtener la empresa y las relaciones desde el servidor.
2. Comprobar primero si rige la restricción de auditoría. Si rige, devolver únicamente la vista autorizada para ese expediente o denegar. Para las demás cuentas determinar las fuentes vigentes. Para acciones configurables admitir una concesión de perfil, una individual o una autorización institucional compatible. Conservar los derechos propios, por encargo y por suplencia solo en las operaciones definidas por su regla. Las operaciones reservadas y contextuales exigen su autoridad específica.
3. Exigir que **una misma fuente** cubra la operación y el objeto completos. Unir las fuentes válidas mediante «o». Si hay varias operaciones requeridas, comprobar **todas** sobre sus objetos correspondientes, aunque provengan de asignaciones distintas. Separar listas de empresas y listas de permisos produciría combinaciones indebidas.
4. Aplicar restricciones de estado, clase, relación, segregación, vigencia del documento y facultades sobre orígenes y destinos. Un resultado incompatible bloquea la operación aunque haya varias vías de permiso. En los campos modificados, comprobar cada facultad antes de guardar cualquier cambio.
5. Generar listas con filtros de autorización antes de contar, agrupar, ordenar o paginar. Evitar duplicar filas y sumas cuando coinciden dos vías mediante subconsultas de existencia. Conservar en el panel las métricas agregadas que le estén autorizadas. Proteger por separado cada enlace y detalle.

La vista previa muestra el origen y el posible ámbito. Si hace falta conocer el objeto o su estado para decidir, informa **condicionado**. No revela la existencia de expedientes inaccesibles. Cada cambio actualiza o invalida los datos de autorización reutilizados. En la primera entrega, evitar cachés de permisos efectivos entre peticiones. Indexar por titular, vigencia, estado, ámbito y versión, y por código en la relación de permisos. Comparar consultas y tiempos con la referencia del módulo.

### 5. Auditoría de solo lectura y controles de dominio

**Responsabilidades.** El OSI planifica la auditoría, selecciona el expediente, concede acceso, registra con su propia identidad las observaciones recibidas y documenta su procedencia. También vincula acciones, actualiza el seguimiento y cierra la auditoría. El auditor examina lo liberado. El sistema registra cada consulta sin atribuir cambios de negocio al auditor.

**Alcance de P06.** Aceptar únicamente una auditoría identificada por empresa, tipo e ID. Intersectar la vigencia de la designación con las fechas de la auditoría, conservando incluido el día final según el [manual](../../../docs/manual/07-incidentes.md). Traducir ese día al inicio del día siguiente en la zona de negocio y luego a UTC para aplicar el límite exclusivo. Verificar al presentar cada respaldo que sigue incluido y liberado. Al vencer, revocar o retirar el respaldo, denegar también el enlace previamente emitido.

**Vista y escrituras.** Para P06, `audits.view` habilita una proyección limitada con los hallazgos y respaldos expresamente habilitados. No concede lectura de todo el módulo, descargas generales, exportaciones ni acceso por los enlaces de origen. El [expediente](../../../app/Review/Services/AuditDossier.php) externo mantiene su propia política de liberación individual. Para ambos tipos de auditor, ocultar los controles de escritura y rechazar toda operación que modifique el SGSI, incluidas revisiones, dictámenes, adjuntos, confirmaciones y cambios por lotes o asistentes. Conservar autenticación, seguridad de la cuenta y trazabilidad automática de la consulta.

**Incompatibilidades.** Comprobar en los dos sentidos la designación y cualquier otra vía de acceso, tanto al solicitar como al aprobar y al usar. Rechazar roles de gestión, encargos con escritura, permisos individuales, delegaciones o perfiles incompatibles que se solapen, incluidos los pendientes o programados. Autorizar únicamente la lectura liberada durante el encargo. Un conflicto sobrevenido bloquea las facultades en conflicto y avisa al OSI. El nombre de un perfil personalizado jamás habilita ni sustituye P06.

| Situación | Decisión de implementación |
| --- | --- |
| Inventario y terceros | Mantener la [comprobación de ambos extremos](../../../app/Workspace/Policies/InventoryPolicy.php) y la empresa de cada vínculo. Las fichas compartidas de clientes y proveedores solo admiten escritura corporativa. La gestión local se delega mediante un perfil personalizado. |
| Controles y evidencias | Crear una solicitud exige acceso al control aplicable. Separar prueba de medida y revisión independiente. Aplicar [segregación y autoridad de prórroga](../../../app/Compliance/Policies/EvidencePolicy.php). Una prórroga no abre respaldos. El titular aporta la evidencia por encargo. El OSI revisa o delega la revisión en una persona independiente cuando corresponda. |
| Documentos | Comprobar versión, [tipo de documento](../../../app/Compliance/Policies/DocumentPolicy.php), quórum y firmantes. Preparar y aprobar políticas y anexos queda reservado. Separar carga, lectura del original, emisión, lectores, constancia externa y confirmación personal. |
| Acciones | En [Treatment](../../../app/Risk/Actions/Treatment.php) exigir `actions.update` para alterar responsable o plazo, `actions.proof` para respaldos y `actions.close` para llegar al 100 %. En [correctivas](../../../app/Workspace/Actions/CorrectiveWork.php) exigir verificación independiente y permiso de cierre al declarar eficacia y completar en la misma transacción. |
| Cambios y privacidad | Verificar la versión exacta antes de decidir o ejecutar. La conservación y disposición se autorizan sobre el tratamiento. Para derechos o incidentes sensibles comprobar [todos los tratamientos relacionados](../../../app/Extension/Policies/PrivacyPolicy.php) en una empresa. |
| Riesgos y comité | Registrar una aceptación y proponer una excepción son acciones distintas. La excepción requiere decisión del comité. La suplencia solo abarca facultades delegadas de riesgos, acciones, incidentes, auditorías y evidencias. Se mantienen los límites de emergencia y unanimidad. |
| Auditoría y entregas | Mantener la [lectura externa](../../../app/Risk/Policies/RiskPolicy.php) individual y temporal, sin perfil interno. Aplicar las reglas del expediente y del remitente. Confirmar entrega requiere descarga anterior del mismo paquete y autorización vigente. |
| Canales | Historial de chat permitido en lectura al deshabilitarlo, escritura solo con canal activo. Restringir notas privadas al oficial. Filtrar los avisos antes de emitirlos y verificar el destino al abrirlo. |
| Archivos y trabajos | Exigir [intercambio y permiso del módulo](../../../app/Exchange/Policies/ExchangePolicy.php) en la misma empresa, respetar la titularidad del lote y los requisitos adicionales de benchmarks. Repetir al ejecutar, reintentar y descargar. En la [incorporación del SGSI](../../../app/Assistance/Policies/IntakePolicy.php) exigir el lote propio y validar cada destino. |
| Asistentes | [MCP](../../../app/Mcp/Services/Connector.php) queda limitado a lectura autorizada según proveedor, consentimiento, token y campos habilitados. En [asistencia local](../../../app/Assistance/Policies/LocalPolicy.php) intersectar cliente, sesión, clase y operación permitidas. Confirmar cada escritura y volver a evaluar el permiso de negocio. |

### 6. Cambios de estado, fallos y auditoría

- Mantener el proceso de `Privilege`. Las altas y bajas de roles protegidos siguen su circuito global. Para nuevas concesiones individuales usar el mismo catálogo y controles que para perfiles. Resolver requisitos de selección con concesiones vigentes en igual o mayor ámbito durante el período solicitado y volver a comprobarlos al usar el permiso. El formulario anterior deja de emitir permisos amplios de administración. Un perfil funcional siempre incluye sus propias dependencias de selección.
- Validar la revisión de borrador y bloquear, en orden estable, cuenta, solicitud, versión y concesión sustituida. Una decisión repetida no produce otra alta. Si cambian beneficiario, alcance, versión, elegibilidad o autoridad, detener la decisión y exigir revisión. Una versión o solicitud de acceso jamás cambia por enviar un campo oculto.
- En un reemplazo futuro, asociar la concesión anterior y guardar cuándo termina por sustitución. La anterior autoriza hasta el corte y la nueva desde ese instante si se mantienen las condiciones. Al primer uso en el corte o antes de una operación concurrente resolver bajo bloqueo el reemplazo pendiente. Una tarea periódica puede anticipar la conciliación de vencimientos. Si falla, respetar la vigencia original sin reactivar nada revocado. Un reemplazo ya aplicado queda consumado aunque posteriormente se retire el nuevo permiso.
- Proteger último oficial, [recuperación de cuentas](../../../app/Identity/Policies/AccessPolicy.php), cuentas de auditoría externa y arranque ante solicitudes pendientes, programadas o activas. La [vía de consola](../../../app/Identity/Console/Commands/CreateOfficerCommand.php) y el arranque solo pueden habilitar al primer OSI o recuperar el servicio si no existe un OSI habilitado. Registrar la excepción y cerrar el arranque al terminar. Ninguna protección bloquea una [baja laboral](../../../app/Identity/Actions/Account.php). Una revocación funcional ordinaria no restablece el segundo factor.
- Confirmar cambio e historia juntos, emitir avisos idempotentes después de confirmar y registrar denegaciones sensibles sin guardar contenido. Recertificar la concesión exacta, comprobar privilegios aún efectivos o futuros y explicar cada fuente residual. Si una revisión exige eliminar la facultad completa, queda abierta mientras subsista otra fuente. Solo el OSI administra campañas y decide las revisiones ordinarias. Las revisiones de accesos del OSI se resuelven por acuerdo específico del comité, sin acceso a los demás registros de campaña.

## Risks / Trade-offs

- **Permisos demasiado amplios por compatibilidad** → fijar para cada vía antigua las operaciones que permitía, con pruebas positivas y negativas. Una operación futura siempre exige decisión expresa.
- **Exceso de opciones** → ofrecer seis perfiles iniciales, con cuatro plantillas de delegación, vista de diferencias, selección por tarea y explicaciones en español. Sin selección masiva silenciosa de operaciones sensibles.
- **Diferencia entre listados y acciones** → probar la misma combinación de actor, empresa, tipo, registro y fecha contra política, consulta, archivos, canal y trabajo diferido.
- **Revocación incompleta o costo por registro** → calcular alcance en SQL, registrar fuentes por separado y probar vencimientos y revocaciones simultáneas con varias vías.

### Seguridad y evidencia prevista

| Referencia | Evidencia requerida antes de activar |
| --- | --- |
| [OWASP Top 10 A01](https://owasp.org/Top10/2025/A01_2025-Broken_Access_Control/) y [guía de autorización](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) | Denegación por defecto, restricciones de objeto en cada petición, cambios de empresa, campos no autorizados, archivos y pruebas de paridad entre canales. |
| [MITRE ATT&CK T1098, manipulación de cuentas](https://attack.mitre.org/techniques/T1098/) | Evidencia de intentos de autoasignación y cambio de versión, trazabilidad de altas sensibles, alertas de recuperación y revocación efectiva. |
| [CIS Controls, control 6](https://www.cisecurity.org/controls/access-control-management) | Inventario verificable de facultades, decisiones de concesión, recertificación y baja integral. |

Registrar alcance, entorno, resultados, excepciones y pendientes en [la revisión de seguridad](../../../docs/auditoria/seguridad.md). Esta propuesta define comprobaciones futuras. No acredita su ejecución.

## Migration Plan

1. **Fijar el comportamiento de partida.** En una base aislada, caracterizar las 43 combinaciones declaradas, roles, suplencias, lecturas externas, encargos y permisos históricos. Conservar las identificaciones y fechas originales y detectar concesiones directas de Spatie sin procedencia suficiente.
2. **Expandir sin activar.** Añadir estructuras, restricciones y plantillas idempotentes. Conservar cada permiso histórico compatible con semántica versionada. Ejemplos concretos son mantener el acceso al archivo de las concesiones históricas de lectura de evidencia y limitar la consulta de inventario a su tipo exacto. Una referencia antigua de inventario sin tipo sigue bloqueada. No deducir perfiles de nombres, cargos o coincidencia parcial de facultades.
3. **Comparar en paralelo.** Mantener como autoridad la decisión existente. Medir diferencias por operación, objeto, alcance y canal sin guardar datos de negocio. Ensayar dos veces migración y restauración. Cualquier elevación, pérdida inesperada o referencia sin resolver bloquea el paso a producción del módulo afectado. Exigir aprobación documentada para cambios intencionales. Registrar como diferencias previstas la retirada de administración RBAC al técnico, las restricciones del comité y del arranque y la lectura exclusiva de los auditores. Exigir al OSI revisar y, si procede, volver a presentar los trámites administrativos pendientes que otra persona inició. Conservar el historial. Antes de activar, identificar las designaciones internas de auditoría y conciliar accesos incompatibles sin inferir la función por el nombre del cargo.
4. **Activar por capacidad.** Empezar por Identidad, auditorías y evidencias. Verificar el recorrido del OSI y el auditor sobre un mismo expediente. Habilitar cada facultad solo cuando todas sus entradas y salidas usen la misma decisión. Las plantillas que dependan de módulos pendientes permanecen fuera del selector. Revisar asignaciones históricas con sus responsables antes de reemplazarlas. Eliminar el camino antiguo solo tras comprobar paridad y una restauración.
5. **Reversión.** Antes de emitir nuevas concesiones mantener el esquema aditivo y permitir la lectura anterior solo si preserva las restricciones de auditoría y la exclusividad del OSI. Después, bloquear nuevas escrituras de administración y mantener la última versión compatible con las revocaciones. Suspender la operación afectada si falta equivalencia. Conciliar altas, bajas, fechas y bitácora antes de reabrir. Restaurar una copia antigua sin incorporar las revocaciones posteriores podría recuperar accesos retirados.

## Open Questions

- ¿Qué periodicidad de campaña y qué anticipación de avisos conviene sugerir para cada área? Mientras tanto se conserva la fecha definida por el responsable de la campaña.
- ¿Qué nombres locales o traducciones conviene mostrar junto a las plantillas? Los identificadores y permisos quedan estables.
- El cómputo del voto de un candidato a suplente de emergencia que también integra el comité sigue aplazado en el alcance funcional. Este cambio mantiene las reglas de suplencia vigentes. La exclusión del beneficiario indicada aquí corresponde a las decisiones sobre privilegios.
