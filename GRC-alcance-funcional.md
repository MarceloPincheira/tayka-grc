# Alcance funcional de Tayka GRC

**20 de diciembre de 2026.** Primera ronda de definición funcional, actualizada tras la revisión de los cinco hallazgos prioritarios. Este Markdown es el documento principal del proyecto.

El inventario original reúne **28 funciones** de gobierno, riesgo y cumplimiento. La función 11 quedó retirada por decisión del propietario y conserva su número para trazabilidad. El sistema de gestión de seguridad de la información (SGSI) vincula los riesgos con los controles aplicables, las evidencias y las decisiones de tratamiento. Cada empresa registra su avance y conserva los respaldos de la implementación.

El [manual de uso](docs/manual/README.md#índice-por-función) permite pasar de cada función a sus instrucciones. La función 29 adelanta las consultas delegadas desde asistentes de IA. La numeración conserva el inventario original y no fija el orden de desarrollo.

## Índice

- [Decisiones de la revisión](#decisiones-de-la-revisión)
- [Reglas que se aplican por defecto](#reglas-que-se-aplican-por-defecto)
- [Inventarios y personas](#inventarios-y-personas)
  - [01. Usuarios y cuentas](#01-usuarios-y-cuentas)
  - [02. Activos](#02-activos)
  - [03. Proveedores](#03-proveedores)
  - [04. Clientes e integraciones](#04-clientes-e-integraciones)
- [Marcos de control y madurez](#marcos-de-control-y-madurez)
  - [05. ISO 27001](#05-iso-27001)
  - [06. ISO 27002](#06-iso-27002)
  - [07. CIS Controls](#07-cis-controls)
  - [08. CIS Benchmarks](#08-cis-benchmarks)
  - [09. Madurez inspirada en COBIT](#09-madurez-inspirada-en-cobit)
- [Organización y permisos](#organización-y-permisos)
  - [10. Matriz RACI](#10-matriz-raci)
  - [11. Guardias y escalamiento](#11-guardias-y-escalamiento) (retirada)
  - [12. Organización](#12-organización)
  - [13. Alcance del SGSI](#13-alcance-del-sgsi)
  - [14. Dependencias](#14-dependencias)
  - [15. Permisos y solicitudes](#15-permisos-y-solicitudes)
- [Riesgos y debida diligencia](#riesgos-y-debida-diligencia)
  - [16. Matriz de riesgos](#16-matriz-de-riesgos)
  - [17. Plan de tratamiento de riesgos](#17-plan-de-tratamiento-de-riesgos)
  - [18. Cuestionarios y entregas a terceros](#18-cuestionarios-y-entregas-a-terceros)
- [Aplicabilidad y cumplimiento](#aplicabilidad-y-cumplimiento)
  - [19. Declaración de aplicabilidad](#19-declaración-de-aplicabilidad)
  - [20. Matriz legal y regulatoria](#20-matriz-legal-y-regulatoria)
  - [21. Correspondencia entre controles](#21-correspondencia-entre-controles)
- [Documentos y evidencias](#documentos-y-evidencias)
  - [22. Ciclo de vida documental](#22-ciclo-de-vida-documental)
  - [23. Solicitudes y revisión de evidencias](#23-solicitudes-y-revisión-de-evidencias)
  - [24. Distribución y toma de conocimiento](#24-distribución-y-toma-de-conocimiento)
- [Incidentes, auditorías y dirección](#incidentes-auditorías-y-dirección)
  - [25. Incidentes](#25-incidentes)
  - [26. Auditorías](#26-auditorías)
  - [27. Planes de acción](#27-planes-de-acción)
  - [28. Panel ejecutivo](#28-panel-ejecutivo)
- [Comité, suplencias y comunicaciones](#comité-suplencias-y-comunicaciones)
- [Importación y exportación en Excel](#importación-y-exportación-en-excel)
- [29. Integración con inteligencia artificial](#29-integración-con-inteligencia-artificial)
- [Decisiones pendientes y límites](#decisiones-pendientes-y-límites)

## Decisiones de la revisión

| Tema | Decisión |
| --- | --- |
| [Accesos](#01-usuarios-y-cuentas) | La desvinculación laboral revoca el acceso en toda la organización. El [auditor externo de certificación](#26-auditorías) puede recibir acceso temporal de solo lectura. |
| [Alcance corporativo](#13-alcance-del-sgsi) | La organización identifica una sola vez cada control, riesgo y acción. La implementación corporativa requiere cubrir todas las filiales a las que aplica el control. Un hallazgo puede originar una acción sin riesgo asociado. |
| [Evidencias](#23-solicitudes-y-revisión-de-evidencias) | Si vence el último respaldo suficiente, la verificación queda pendiente. Se conservan la implementación y la última evaluación del riesgo con su fecha. |
| [Suplencias de emergencia](#suplencia-del-oficial) | Se exige unanimidad. Queda aplazado el cómputo del voto de quien integra el comité y es candidato a suplente. |
| [Lectura de políticas](#24-distribución-y-toma-de-conocimiento) | El aviso se envía al aprobar la versión. El plazo empieza cuando la versión está publicada, vigente y disponible para la persona. |

## Reglas que se aplican por defecto

- **Lectura de políticas.** Se exige volver a confirmar la lectura de cada versión. El Oficial de Seguridad de la Información puede desactivar esa exigencia para una versión concreta. El aviso de actualización se mantiene.
- **Segregación de funciones.** Quien presenta una evidencia o solicita una prórroga necesita un aprobador distinto. Esta regla es configurable por empresa.

## Inventarios y personas

Una persona, un proveedor o un documento pueden servir a varias entidades. El GRC conserva una ficha común y registra por separado cada relación, su vigencia, los responsables y el resultado de las evaluaciones.

### 01. Usuarios y cuentas

La ficha personal y la cuenta son independientes. La desvinculación laboral desactiva la cuenta en toda la organización, cualquiera sea la filial contratante. El GRC cierra las sesiones y revoca todos los accesos, incluidas las suplencias y los permisos temporales. Se conservan el historial y la autoría de las acciones. Las tareas pendientes quedan identificadas para su reasignación.

La baja laboral es global y no admite configuración por empresa. Si la persona cambia de cargo o empresa y sigue trabajando en la organización, conserva su cuenta y se ajustan sus asignaciones y permisos.

### 02. Activos

Distinguir la información de los sistemas que la procesan. Registrar al propietario y al custodio, la sensibilidad, la criticidad y los servicios relacionados.

### 03. Proveedores

Identificar por empresa los servicios contratados, el responsable, la vigencia, la criticidad y las evidencias. Un contrato puede terminar en una filial y continuar en otra.

### 04. Clientes e integraciones

Relacionar cada cliente con la entidad, el servicio, la API, el entorno y los permisos. Evaluar por integración qué datos y operaciones quedan expuestos.

## Marcos de control y madurez

### 05. ISO 27001

Distinguir los requisitos del sistema de gestión de los controles del Anexo A. Identificar la edición del catálogo y conservar la que sustentó cada evaluación histórica.

### 06. ISO 27002

Mostrar la orientación disponible para cada control junto con la medida implementada, el responsable y los documentos asociados. Consultar la guía no modifica el número de controles evaluados.

### 07. CIS Controls

Definir a nivel corporativo la edición y el grupo de implementación para cada alcance. Medir el avance sobre las salvaguardas elegidas y mostrar cuáles quedan fuera.

### 08. CIS Benchmarks

Registrar tecnología, activo, perfil, versión, fecha y fuente de la prueba. Distinguir conformidad, fallo, excepción y falta de evaluación. Admitir carga manual e importación.

### 09. Madurez inspirada en COBIT

Comparar en un radar por control el nivel actual y el objetivo en una escala de 0 a 5, con brecha, justificación y evidencia. Informar por separado los controles sin evaluar y excluirlos del promedio.

## Organización y permisos

### 10. Matriz RACI

Relacionar activos, procesos, proveedores y clientes con sus actividades. Incluir automáticamente cada activo, proceso y proveedor, aun sin cargos. Permitir que el OSI edite desde la matriz el custodio (R) y el propietario (A) de la ficha original y reflejar los cambios en ambas vistas. Admitir varios consultados (C), opcionales en las fichas y con al menos uno en actividades manuales. En cada fila, permitir dejar I sin asignar, informar a cargos específicos o incluir a todos los demás con excepciones. Excluir de I a quienes ya tienen R, A o C. Permitir comprobar nombres y total, confirmar una exclusión directamente desde la celda I general y revertirla desde el editor. La distribución identifica a quién informar sin enviar avisos ni acreditar la lectura. Recalcular la distribución de las filas vigentes y conservar la de cada actividad al cerrar su versión. Mantener independientes los responsables de servicios y contratos. Impedir que un mismo cargo asuma R y A en una fila y señalar las coincidencias previas para su revisión. Al crear una actividad de un proceso, sugerir al custodio para R y al propietario para A. Distinguir quién ejecuta, quién responde por el resultado, a quién se consulta y a quién se informa.

### 11. Guardias y escalamiento

**Retirada del SGSI.** Cada área organiza sus turnos y escalamiento fuera de Tayka GRC. Se conserva el historial anterior. Los incidentes se registran sin consultar turnos ni asignar contactos de guardia. Las suplencias del oficial siguen vigentes.

### 12. Organización

Mantener áreas, cargos, funciones y asignaciones con fechas. Al cambiar el titular de un rol se conserva el historial del anterior.

### 13. Alcance del SGSI

Cada instalación admite un único grupo empresarial opcional. Cuando existe, abarca todas las empresas del directorio y se configura una sola vez. Solo las sociedades pueden recibir obligaciones, custodiar documentos y figurar como destinos de empresa. Sin grupo se trabaja directamente con las empresas. La organización determina la aplicabilidad de los controles y registra los procesos, las partes interesadas, las necesidades y las exclusiones justificadas por empresa, servicio y período.

Las consultas consolidadas reconocen el grupo con independencia de cómo se elija la empresa custodia de los documentos. Cada control, riesgo y acción tiene un identificador único dentro de la organización. La matriz permite consultar la implementación, las evidencias y las brechas por empresa sin duplicar los registros corporativos.

### 14. Dependencias

Recorrer las relaciones entre procesos, clientes, servicios, activos y proveedores para identificar qué puede verse afectado y por qué.

### 15. Permisos y solicitudes

Aplicar los permisos por rol, acción, objeto y alcance, también en búsquedas y exportaciones. Una solicitud aprobada en Slack queda pendiente de verificar hasta confirmar la concesión efectiva.

#### Búsqueda interna

El buscador admite coincidencias aproximadas y respeta los permisos. En la biblioteca busca por código, título y contenido, y muestra un fragmento de la última versión que la persona puede leer. La bitácora identifica al autor, la fecha y el resultado de los cambios, las consultas sensibles y las exportaciones.

La búsqueda global complementa las coincidencias directas con pasajes y títulos de significado similar. Los permisos del archivo rigen también las sugerencias, las referencias, la comparación de consultas y los recuentos.

## Riesgos y debida diligencia

### 16. Matriz de riesgos

Se registran escenario, activo o proceso, amenaza, vulnerabilidad, cargo propietario, entidad y controles. Cada escenario conserva su [método de evaluación](docs/riesgos-y-diligencia.md#elegir-el-método). Se admite la matriz simple y los métodos guiados por activo o por proceso. Cada evaluación conserva la fecha, los factores, la escala aplicada y la justificación del resultado.

| Medida | Qué representa | Ejemplo |
| --- | --- | ---: |
| Riesgo inherente | Exposición antes de considerar los controles. | 20 |
| Residual actual | Última exposición evaluada con los controles verificados en la fecha de evaluación. | 15 |
| Residual proyectado | Estimación al añadir o quitar controles en un borrador. | 10 |

*Puntajes ilustrativos en una escala de probabilidad por impacto. Aprobar una mejora no cambia el valor 15. La reevaluación con evidencia determinará si el riesgo bajó.*

Si vence la última evidencia suficiente de un control, el GRC conserva el valor y la fecha de la última evaluación del riesgo residual hasta que se vuelva a evaluar. La verificación pendiente queda visible junto al resultado.

#### Aceptaciones y excepciones

El comité puede aprobar excepciones con límites, controles compensatorios y fecha de revisión. Las aceptaciones de riesgo y las excepciones con plazo no se renuevan automáticamente. El oficial recibe un aviso antes del vencimiento o si cambian las condiciones.

### 17. Plan de tratamiento de riesgos

El plan tiene un módulo propio vinculado a la matriz. Una acción puede originarse en un hallazgo de auditoría y vincularse más adelante a uno o varios riesgos. El vínculo conserva el hallazgo de origen y la identidad de la acción. Se registran una vez el responsable, el plazo, el avance y las evidencias. Su efecto se evalúa por separado para cada riesgo.

Si falla un control compartido, el oficial puede ver los riesgos, las decisiones y las acciones relacionadas. El simulador permite probar alternativas en borradores aislados. Quedan fuera el envío del escenario al comité y la creación automática de un plan desde ese borrador.

### 18. Cuestionarios y entregas a terceros

El módulo de debida diligencia (due diligence) distingue lo que la empresa solicita a terceros de lo que estos le piden. La condición de cliente o proveedor, incluida la consultoría de preparación para una auditoría, no otorga cuentas ni enlaces de acceso al GRC. El acceso de un auditor de certificación se autoriza individualmente según la sección [26. Auditorías](#26-auditorías).

#### Cuando la empresa recibe un cuestionario

| Paso | Qué hace el GRC y quién decide |
| --- | --- |
| Comparar | Identifica preguntas nuevas, modificadas e iguales respecto del cuestionario anterior. Para las iguales, recupera la respuesta anterior como borrador revisable. |
| Consultar la biblioteca | Sugiere respuestas aprobadas para el ámbito corporativo o la entidad evaluada. Cada respuesta conserva sus políticas, controles y evidencias. Si cambia el respaldo o vence, queda pendiente de revalidación y se avisa al responsable. |
| Distribuir y revisar | Cada área recibe sus preguntas y plazos en la bandeja interna. El GRC señala discrepancias en datos comparables del mismo alcance y período. El oficial aclara diferencias y revisa el conjunto antes de exportar. |
| Preparar la entrega | El perfil del destinatario define campos, exclusiones y filtros. Se pueden ocultar datos sensibles en las copias sin alterar los originales. El ZIP incluye lo autorizado y un índice por requisito. |
| Confirmar el envío | El área encargada entrega el paquete por su canal habitual. El GRC registra el destinatario, las versiones, quién autorizó la entrega y la fecha de envío confirmada por el área. Generar o descargar el archivo no equivale a enviarlo. |

#### Cuando se repite una solicitud

Se puede preparar un borrador desde la última entrega. El GRC identifica documentos vigentes, nuevas versiones y evidencias que deben actualizarse. Si un documento compartido cambia o se invalida, avisa al oficial y muestra qué destinatarios recibieron esa versión. El oficial evalúa cómo proceder.

#### Compromisos por destinatario

Una respuesta puede vincularse a una acción existente del plan de tratamiento o dar origen a una nueva. El plazo interno y las fechas comprometidas con cada tercero son independientes.

**Ejemplo.** Si el equipo traslada a julio un control prometido a un banco para junio, el GRC conserva junio como fecha externa y alerta al oficial. El área correspondiente gestiona cualquier comunicación con el banco.

## Aplicabilidad y cumplimiento

### 19. Declaración de aplicabilidad

La declaración de aplicabilidad (SoA) registra la decisión corporativa sobre qué controles aplican a cada alcance, su justificación y su vínculo con los requisitos legales. Cada filial informa el estado de los controles que le corresponden. En un alcance de grupo se elige el control una vez y se proponen las empresas pendientes. Se pueden excluir empresas de la operación sin cambiar la declaración del grupo.

### 20. Matriz legal y regulatoria

Cada obligación identifica la norma, el artículo, el deber y su vigencia. Se registra por empresa aunque aún no exista una decisión de aplicabilidad. El grupo propone todas sus sociedades autorizadas y permite excepciones. La edición conserva la selección guardada y permite modificarla explícitamente. Cada empresa mantiene su cargo responsable, su estado y su propio respaldo. Se conservan los vínculos históricos con la SoA. Ambas vistas admiten filtros por país, empresa y alcance.

### 21. Correspondencia entre controles

Relacionar controles de marcos distintos para identificar coincidencias. Reutilizar el respaldo solo cuando el período y el alcance cubiertos lo permitan.

#### Matriz de cobertura por empresa o alcance

La matriz de cobertura muestra los controles en filas y las empresas o alcances en columnas. Cada celda resume la aplicabilidad, la implementación y el respaldo disponible a partir de los registros existentes.

**Implementación corporativa.** El control figura como implementado cuando lo aplican todas las filiales incluidas en su alcance. Si lo implementaron cuatro de cinco, el avance es del 80 % y el estado sigue siendo «En proceso». La cobertura se calcula sobre el alcance corporativo completo, incluso al consultar una sola filial.

**Verificación.** La vigencia de las evidencias se evalúa por separado. Por ejemplo, una política corporativa puede aplicar a Chile y México. Si el equipo solo probó su operación en Chile, México seguirá pendiente de verificación. El oficial podrá abrir esa celda y solicitar la evidencia que falta.

El seguimiento de controles admite registros manuales desde el inicio y deja las integraciones automáticas para una evolución posterior.

## Documentos y evidencias

### 22. Ciclo de vida documental

El documento pasa por borrador, revisión, aprobación, publicación, vigencia y obsolescencia. Las aprobaciones dependen del tipo de documento. Cada control conserva el vínculo con la versión que respaldó su evaluación.

### 23. Solicitudes y revisión de evidencias

Desde la matriz de cobertura, el oficial solicita una evidencia o reúne varias del mismo responsable en una tarea. Puede programar solicitudes recurrentes. Cada período y cada evidencia conservan su plazo, su estado y sus correcciones.

**Lectura de adjuntos.** Para los controles aplicables del Anexo A de ISO 27001, la plataforma extrae texto y reconoce imágenes localmente. Cada cita conserva la versión y el período de la solicitud. Un revisor autorizado puede cotejar el original y repetir la lectura. La aprobación y el estado del control siguen su flujo habitual. Cada persona puede guardar consultas privadas y comparar los resultados con la referencia inicial dentro de su acceso actual.

**Vencimiento del respaldo.** Si al vencer una evidencia la filial queda sin respaldo vigente suficiente, la verificación pasa a pendiente tanto en esa filial como en el grupo. El control conserva su estado de implementación. Por ejemplo, si las cinco filiales ya lo implementaron y vence la única evidencia de México, la cobertura sigue en el 100 % y la verificación corporativa queda pendiente. El riesgo residual conserva su último valor y fecha hasta la reevaluación.

**Aprobación parcial.** Si llegan diez evidencias y se observan dos, las ocho aprobadas conservan su estado. El responsable recibe las observaciones correspondientes a las otras dos.

**Seguimiento.** Los avisos de vencimiento y atraso llegan al rol de Oficial de Seguridad de la Información. El oficial registra sus gestiones y decide si escala el caso. El GRC no avisa automáticamente a la jefatura.

**Compromiso y prórroga.** Prometer una entrega posterior mantiene el vencimiento original y el cómputo del atraso. Solo una prórroga aprobada modifica el plazo. Se conservan fecha original, motivo, decisión y autor. Por defecto decide el oficial, salvo que se configure otro rol por empresa o alcance.

**Segregación de funciones.** Por defecto, quien presenta una evidencia o pide una prórroga requiere otro aprobador, incluso durante una suplencia. La empresa puede configurar esta regla.

### 24. Distribución y toma de conocimiento

| Momento | Regla de acceso o seguimiento |
| --- | --- |
| Al aprobar | Cada usuario con acceso recibe de inmediato un aviso en la bandeja interna. El oficial define a qué empresas, áreas o cargos se exige la lectura y fija el plazo. |
| Al entrar en vigor | Los lectores consultan únicamente la última versión publicada y vigente. Si la nueva versión entra en vigor más adelante, la anterior sigue disponible hasta esa fecha. |
| Al iniciar el plazo de lectura | Para cada destinatario, el plazo empieza cuando la versión está publicada, vigente y disponible para su lectura. Hasta entonces no se contabiliza atraso. |
| Al pedir confirmación | Cada versión exige una nueva confirmación por defecto. El oficial puede desactivar esa exigencia para una versión concreta. El aviso de actualización se mantiene. |
| Al revisar pendientes | Registrar persona, versión y fecha de la confirmación. Admitir constancias externas para quienes carecen de cuenta. El historial de versiones y lecturas queda restringido para auditoría. |

Si una política se aprueba el 1 de junio, se publica el 5 de junio y entra en vigor el 1 de julio, el aviso se envía el 1 de junio. Para quien pueda consultarla el 1 de julio, el plazo comienza ese día. Si recién tiene acceso el 3 de julio, su plazo comienza el día 3.

## Incidentes, auditorías y dirección

### 25. Incidentes

Vincular cada incidente con los riesgos afectados, el respaldo de lo ocurrido y las medidas de respuesta o corrección.

### 26. Auditorías

Vincular hallazgos, no conformidades, evidencias y acciones. El acceso depende de la función que desempeña cada persona.

- **Auditor interno.** Utiliza una cuenta individual con los permisos de su función y alcance.
- **Consultor de preparación.** Apoya la preparación de la auditoría externa como proveedor, sin acceso al GRC.
- **Auditor externo de certificación.** Puede recibir acceso individual de solo lectura, limitado al alcance autorizado y al período de la auditoría. El acceso vence al terminar ese período. Si su firma también presta otros servicios, la autorización se limita a la persona designada para auditar y no se extiende al resto de la firma.

### 27. Planes de acción

Una misma acción puede atender hallazgos de auditoría, incidentes, acuerdos del comité, riesgos y compromisos con terceros. Puede crearse directamente desde un hallazgo sin asociar un riesgo. Si después se vincula con otros registros, se conservan todos los vínculos de origen, el responsable, el plazo y la evidencia de cierre. Las fechas comprometidas con terceros se gestionan por separado.

### 28. Panel ejecutivo

El panel es configurable. La dirección podrá filtrar por **empresa, país, alcance y período**. Cada indicador abrirá los registros que explican el resultado, dentro de los permisos de quien consulta.

La [vista general del SGSI](docs/riesgos-y-diligencia.md#revisar-el-estado-del-sgsi) reúne la matriz de riesgos con contadores por celda, las brechas de madurez y los pendientes de seguimiento. Conserva los filtros del panel al explorar un contador y permite abrir la ficha correspondiente.

| Pregunta de dirección | Información que mostrará el panel |
| --- | --- |
| ¿Qué requiere atención? | Riesgos críticos, controles pendientes, incidentes y hallazgos. Desde un riesgo se podrá consultar la decisión del comité y las acciones que sigan abiertas. |
| ¿Qué cobertura tiene cada control? | Avance de implementación por filial y del grupo, separado del estado de verificación. Si falta respaldo vigente, se muestra la última evaluación del riesgo residual con su fecha. |
| ¿Cómo evolucionamos? | Evolución del cumplimiento y de la madurez por control. Cada empresa configura indicadores de desempeño y riesgo, objetivos y resultados clave. Los umbrales y semáforos son opcionales. |
| ¿Qué está vencido? | Avance de los planes de tratamiento y compromisos vencidos. La fecha acordada con un tercero seguirá visible aunque se reprograme el trabajo interno. |

## Comité, suplencias y comunicaciones

### Cómo se toma y se conserva una decisión

| Etapa | Acción y registro |
| --- | --- |
| Preparar la sesión | El GRC propone una agenda con acuerdos pendientes o vencidos, avances y temas que requieren decisión. El oficial puede editarla y elevar un riesgo, hallazgo o control a la agenda o a votación urgente. |
| Votar | Cada comité configura su quórum y la mayoría por tipo de acuerdo. En votaciones urgentes fuera de sesión, los integrantes votan desde su bandeja dentro de un plazo. Los votos y el resultado quedan registrados para la próxima acta. La regla de unanimidad para suplencias de emergencia se mantiene. |
| Formalizar el acta | La agenda sirve de borrador. El acta recoge asistencia, deliberaciones, votos y acuerdos. Los integrantes configurados revisan y firman la misma versión. Una vez oficializada queda en solo lectura. Las correcciones se documentan mediante enmiendas. |
| Dar seguimiento | Los asuntos postergados pasan a la próxima agenda. Cada acuerdo puede generar tareas. El registro de origen muestra la decisión, la fecha y las acciones pendientes. Para cada riesgo se conserva su estado al decidir y se puede comparar con el actual. |

### Suplencia del oficial

**Programada.** El oficial designa a una persona, los permisos y el período. Al terminar se retiran los permisos delegados y el titular recibe un informe de acciones, decisiones y pendientes.

**De emergencia.** Si el oficial no puede intervenir, el comité activa a un suplente previamente registrado con cuenta propia. Se exige unanimidad sobre la persona, los permisos y la duración. Si el oficial integra el comité y está impedido, queda fuera del cómputo. Cada voto queda registrado.

**Caso aplazado.** Si la persona propuesta como suplente también integra el comité, queda pendiente decidir cómo computar su voto. Se resolverá cuando se presente el caso. Se mantiene la exigencia de unanimidad.

### Bandeja interna, chat y Slack

La bandeja gestiona avisos, solicitudes, votos y aprobaciones sin servidor de correo. El oficial configura por empresa el chat, Slack, ambos o ninguno. Si se desactiva el chat, su historial queda en solo lectura para quienes tengan permiso.

Los hilos internos se vinculan a solicitudes, controles, riesgos o hallazgos. Un enlace de Slack puede respaldar un compromiso y un recordatorio. Las notas privadas pertenecen al rol del oficial, conservan la autoría y quedan fuera del chat compartido y de Slack.

## Importación y exportación en Excel

| Operación | Regla de funcionamiento |
| --- | --- |
| Configurar la plantilla | Cada empresa relaciona sus columnas con los campos del GRC y guarda la configuración. Al exportar la matriz conserva los nombres y el orden de las columnas. |
| Detectar coincidencias | Las filas con el mismo identificador corporativo de acción se agrupan y conservan todos sus vínculos. Si solo coincide un código local o la descripción, el usuario confirma la agrupación. |
| Revisar antes de cargar | La vista previa señala diferencias de plazo, responsable u otros valores. El usuario puede corregir un registro o aplicar una corrección a las filas que seleccione y validarlas de nuevo. |
| Cargar por partes | Se pueden importar los registros válidos, descargar en Excel los rechazados con el motivo de cada error y volver a cargar solo las correcciones. |
| Actualizar o revertir | La carga incremental muestra el antes y el después. El usuario elige los cambios y conserva registros ausentes del archivo. La reversión protege las ediciones posteriores y queda en la bitácora. |

## 29. Integración con inteligencia artificial

Cada instalación puede habilitar el [conector MCP de solo lectura](docs/conector-mcp.md) para ChatGPT y Claude. La organización selecciona asistentes, cuentas y categorías. Cada titular inicia sesión con segundo factor, revisa el destino y los campos que pueden salir, y autoriza o cancela. Puede consultar y revocar sus conexiones en **Mi perfil → Conexiones**.

Las consultas de controles, madurez, riesgos, documentos vigentes y solicitudes de evidencia se limitan a los permisos actuales del titular. El conector devuelve campos estructurados y metadatos. Los archivos, textos documentales, notas, comentarios y decisiones de negocio quedan fuera. Las concesiones, consultas, denegaciones identificadas y revocaciones quedan en la bitácora.

La revisión básica de coherencia usa reglas sobre campos estructurados. Para texto libre, la IA opcional podrá señalar posibles contradicciones con otras respuestas, políticas y controles. La decisión final será del revisor. La incorporación de evidencias por MCP también queda para una etapa futura.

Antes de ampliar la integración a textos libres o adjuntos se deberá definir la revisión de cada envío por el titular y conservar la trazabilidad de la decisión humana.

## Decisiones pendientes y límites

### Por precisar

- Campos adicionales de la declaración de aplicabilidad y de la matriz legal. Queda por decidir si una incorporación futura al grupo requiere proponer una revisión conjunta de las obligaciones ya guardadas.
- Separación interna de los catálogos de áreas, cargos y funciones.

### Para una etapa posterior

- Resolver el [voto del candidato a suplente](#suplencia-del-oficial) cuando se presente ese caso en el comité.
- Carga de actas firmadas mediante plataformas externas.
- Gobernanza especializada de IA y auditoría detallada del consumo de tokens y los costos. Cloudflare Gateway sigue en evaluación.

### Fuera del alcance acordado

- Declaración de conflictos de interés con recálculo del quórum.
- Acceso al GRC por la sola condición de cliente, proveedor o consultor de preparación. El permiso temporal del auditor de certificación se rige por la sección 26.
- Envío automático de documentos a terceros.
- Envío de escenarios del simulador al comité o generación automática de planes a partir de esos borradores.

---

**Antecedentes.** La comparativa `GRC-comparativa-funcional.pdf` sirvió de referencia para las primeras 16 funciones y la integración futura. Las decisiones de la sesión del 20 de diciembre de 2026 actualizan esa base, incluido el plan de tratamiento de riesgos como módulo propio.
