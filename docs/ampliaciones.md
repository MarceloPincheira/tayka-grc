# Continuidad, capacitación, cambios y privacidad

Para seguir una tarea completa, consulta [cómo probar un plan de recuperación](manual/07-incidentes.md#probar-el-plan-de-recuperación) o el [manual de capacitación, cambios y privacidad](manual/10-operaciones.md). Los cuatro módulos utilizan el directorio de Organización. Las fichas se abren desde el listado o con un enlace que incluye el identificador del registro. El servidor comprueba la vigencia al abrir la ficha, guardar y descargar. Cada listado muestra hasta 25 registros por página.

## Accesos

En **Organización → Accesos**, solicita el permiso para la empresa o el registro correspondiente. El alta requiere administración con alcance de empresa o grupo. La cuenta de oficial conserva sus atribuciones. Una concesión pendiente, vencida o revocada no habilita operaciones.

| Destino | Permiso | Alcance individual |
| --- | --- | --- |
| Continuidad, `/continuidad` | `continuity` | Análisis del proceso, planes, simulacros y anexos |
| Capacitación, `/capacitacion` | `training` | Campaña y seguimiento de participantes |
| Cambios, `/cambios` | `changes` | Solicitud, versiones, decisiones e historial |
| Privacidad, `/privacidad` | `privacy` | Tratamiento, evaluaciones y conservación |
| Expedientes de privacidad | `privacy_cases` | Solicitudes e incidentes de los tratamientos autorizados |

Los permisos de consulta permiten abrir el detalle. Administrar incluye las operaciones del registro. En Cambios, **Aprobar** permite votar sin administrar el plan. Una persona convocada a capacitación con vínculo vigente en la empresa puede consultar su propia asignación y descargar sus propios respaldos. Ese acceso por participación excluye resultados de otros participantes y totales de la campaña.

Los expedientes requieren además permiso de consulta sobre *todos* los tratamientos afectados. Para responder se comprueba la administración de expedientes en cada tratamiento. En incidentes se exige también acceso al incidente original. Ver una ficha común de proveedor o un incidente nunca habilita por sí solo la consulta de su expediente.

## Registrar y comprobar la recuperación

1. En **Continuidad → Crear análisis**, elige la empresa, el proceso del inventario y el cargo. Registra impactos por duración en minutos. El tiempo objetivo de recuperación (RTO) debe caber en la interrupción máxima tolerable. El punto objetivo de recuperación (RPO) expresa cuántos minutos de datos se admite perder.
2. Selecciona servicios, activos y proveedores autorizados. La criticidad procede de los activos, contratos y relaciones de servicio que se pueden consultar. Cuando una referencia queda fuera del alcance, se oculta y se impide sustituir la versión desde una vista incompleta.
3. En **Crear versión del plan**, documenta activación, recursos, responsable, operación temporal, recuperación y retorno. Puedes incluir un anexo privado. Cada nueva versión conserva su vínculo con la versión del análisis utilizada.
4. En **Programar simulacro**, selecciona plan, escenario y fecha. Registra los participantes, resultados y evidencia. Si hay desviaciones, crea las mejoras en **Acciones** con cargo y plazo y vincúlalas al cerrar el ejercicio. La ficha permite volver a cada acción autorizada.
5. Compara por separado los minutos de recuperación y de datos perdidos. Una revisión posterior del análisis conserva los objetivos originales del ejercicio. El simulacro queda fuera del registro de incidentes.

## Organizar el plan anual

Abre **Organización → Capacitación**. Si administras cursos y además tienes inscripciones, elige **Plan de capacitación** para gestionar campañas o **Mis capacitaciones** para estudiar. Si solo tienes una de esas funciones, entras directamente en la vista correspondiente.

Busca por nombre del curso o empresa y filtra por empresa o año de inicio. **Volver al listado** conserva esa selección. **Limpiar filtros** recupera el listado completo. El avance del plan se calcula sobre todas las campañas que coinciden con los filtros. Una persona en tres cursos suma tres inscripciones. Los casos **Fuera de plazo** ya están incluidos en **Pendientes**.

### Crear una campaña

1. Revisa la [nómina y sus cargos](nomina-activos.md). Cada participante debe tener una asignación vigente. Para acceder al curso en línea y recibir el aviso necesita además una cuenta vinculada y habilitada.
2. Pulsa **Crear campaña**. En **Campaña y participantes**, elige la empresa, el cargo responsable, el objetivo y las fechas. Por ejemplo, tras una inducción sobre incidentes la persona debería saber dónde informar una pérdida de equipo.
3. Revisa los nombres y cargos en **Participantes**. Sin filtros se convoca a toda la empresa. Si marcas áreas o cargos basta coincidir con uno de ellos. Cada persona se inscribe una sola vez. El servidor recalcula la selección al publicar.
4. Pulsa **Continuar**. En **Material y evaluación**, escribe las instrucciones y elige cómo acreditar el curso. Puedes adjuntar una presentación PDF de hasta 10 MB y un enlace HTTPS al video. Comprueba el acceso al video con una cuenta de participante. El video se abre en el proveedor externo y el sistema no mide el tiempo de reproducción.
5. En **Revisar y publicar**, comprueba las preguntas, los requisitos y las personas convocadas. Pulsa **Volver** para corregir cualquier dato sin perder el material. **Publicar campaña** genera las inscripciones y el aviso a las cuentas internas habilitadas.

| Modalidad | Configuración | Qué permite obtener el certificado |
| --- | --- | --- |
| Taller presencial | Asistencia obligatoria y puntaje vacío | El responsable registra asistencia y adjunta evidencia |
| Curso en línea | Asistencia opcional, cuestionario y puntaje de 1 a 100 | La persona responde y alcanza el mínimo |
| Evaluación externa | Puntaje de 0 a 100 sin cuestionario | El responsable registra la nota y su respaldo |
| Mixta | Asistencia obligatoria más una evaluación | Se cumplen ambos requisitos |

Con **Agregar pregunta** puedes preparar entre una y diez preguntas de dos a cuatro opciones distintas. Marca una respuesta correcta por pregunta. Al agregar la primera, el formulario sugiere 80 puntos si el campo está vacío. Todas pesan igual. El servidor calcula el porcentaje de aciertos y descarta la parte decimal. Si el curso exige un mínimo de 80 y hay tres preguntas, dos aciertos suman 66 puntos.

### Preparar preguntas con ChatGPT o Claude

1. Si ya tienes una presentación en un lote de **Incorporar SGSI**, puedes usar esa fuente antes de publicar. Para usar una campaña publicada, abre **Material y evaluación → Actualizar material → Preparar con ChatGPT o Claude**. La campaña debe tener un puntaje mínimo positivo. El enlace abre [Asistencia local](asistencia-local.md#compartir-un-fragmento-de-texto) con el curso seleccionado.
2. Elige la conexión. Revisa el texto de la versión publicada, incluido el extraído del PDF. Para imágenes escaneadas prepara primero una transcripción revisada. Los archivos recién seleccionados en el formulario aún no están publicados. Autoriza únicamente el pasaje necesario, hasta 4000 caracteres. El proveedor puede procesar lo compartido.
3. Indica en la aplicación el número de envío y pega la instrucción del formulario. El número permite una entrega durante 15 minutos. La entrega se bloquea si cambian la versión o los permisos.
4. Pega el JSON en **Borrador de preguntas** y pulsa **Cargar borrador**. Comprueba la exactitud de cada enunciado y la respuesta marcada. Puedes corregir el texto y quitar preguntas. Publica cuando lo hayas revisado. Si actualizas el material, una lista nueva reemplaza el cuestionario completo. Si la dejas vacía se conserva el existente.

### Seguimiento y certificado

- El participante abre el curso desde el aviso o **Capacitación**. Puede estudiar el material y confirmar la lectura para dejar constancia. Desde la fecha de inicio puede responder el cuestionario. **Mi evaluación** indica cuántas preguntas ha respondido. Cada intento guarda el resultado, las respuestas elegidas y su versión en un respaldo privado. Si no alcanza el mínimo, puede intentarlo de nuevo.
- El responsable abre **Seguimiento → Participantes**, busca por nombre o cargo y filtra por estado. Al desplegar el nombre de una persona ve sus resultados y puede registrar asistencia, revisar evidencias o descargar el certificado cuando corresponda. Una inscripción pendiente aparece **Fuera de plazo** al día siguiente del vencimiento. Se admite una finalización tardía. Para altas posteriores que coinciden con los filtros originales, utiliza **Incorporar a la campaña**. Se conserva el historial de bajas.
- Al publicar otro material, quien sigue pendiente debe confirmar de nuevo la lectura si desea dejar constancia, y aprobar la evaluación de la versión vigente si se exige. La asistencia es de la campaña. Se conservan las aprobaciones obtenidas. Si todas las personas deben repetir el curso, crea otra campaña.
- Al cumplir los requisitos, **Descargar certificado PDF** entrega una página con identificación, fecha y referencia `CAP-{campaña}-{inscripción}`. Quien tenga acceso puede cotejarla en la ficha. Se mantiene la ruta de HTML imprimible. El certificado registra la finalización, carece de firma digital y requiere una comprobación adicional si se quiere demostrar competencia práctica.

### Validar un certificado

1. Abre el curso desde **Mis capacitaciones** o despliega el nombre de la persona en **Seguimiento**. La franja **Certificado de finalización** descarga el PDF. Los enlaces **Archivo de asistencia** y **Archivo del intento** descargan evidencias por separado e indican el formato.
2. Abre **Validar certificado**. En una copia impresa, revisa que coincidan la referencia, la persona, la empresa, el curso y la fecha, además de los 64 caracteres de **SHA-256 de los datos del certificado**. Esta huella cambia si se actualiza un nombre.
3. Para validar una copia digital, pulsa **Seleccionar PDF para validar**. El navegador calcula la huella del archivo completo en el equipo y envía solo esos 64 caracteres. La conexión requiere HTTPS o localhost. El tamaño máximo de la copia es 10 MB.
4. Una coincidencia indica que el archivo es idéntico a una emisión registrada para esa inscripción, incluso si los nombres actuales han cambiado. Cada descarga puede tener una huella de archivo diferente. Si no hay coincidencia, comprueba la referencia y descarga una nueva copia. Las emisiones anteriores al registro de huellas no se pueden comprobar por este método.

La comprobación depende de conservar la bitácora de emisión. La huella impresa identifica los datos y la del PDF abarca todos los bytes del archivo, incluida la propia huella impresa.

Para el SGSI, relaciona cada objetivo con los cargos afectados, el resultado que esperas y una forma de comprobarlo en el trabajo. La evaluación de eficacia y las evidencias que se conservan dependen del alcance y de los controles aplicables de [ISO/IEC 27001](https://www.iso.org/standard/27001).

## Autorizar un cambio

En **Cambios → Solicitar cambio**, elige el tipo tecnológico u organizacional e identifica los procesos, servicios, activos, personas o controles afectados. Define los riesgos, las medidas y el número de autorizaciones. Describe cada paso de ejecución y reversión con cargo y fecha prevista. Incluye el criterio para revertir.

La aplicación registra cada decisión con su motivo, empresa, autor, fecha y versión. Cada cuenta vota una vez por versión. Un rechazo impide iniciar la ejecución de esa versión. Revisar el alcance antes de ejecutar conserva los votos anteriores y abre otra versión pendiente de autorización. Cuando un cambio afecta a dos sociedades, registra una solicitud en cada una.

Al ejecutar, registra en orden los pasos y sus respaldos. Si corresponde volver atrás, registra el motivo de la reversión y los pasos realizados. Después contrasta el resultado con el objetivo, detalla las desviaciones y vincula las acciones de seguimiento. El cierre exige revisión y evidencias íntegras. Las acciones vinculadas mantienen su propio estado.

## Gestionar datos personales

- **Tratamientos.** Registra categorías de titulares y datos, una base de legitimación por finalidad y la vigencia de cada relación con un encargado o destinatario. La ficha del proveedor se reutiliza por empresa.
- **Evaluación de impacto.** Registra riesgos para los titulares, medidas, responsable, riesgo residual, decisión y motivo. Al cambiar la finalidad queda una nueva versión pendiente de evaluación.
- **Derechos.** Abre el expediente con una referencia interna sin datos identificativos, derecho, tratamientos, fecha de recepción, responsable y plazo. La solicitud vencida permanece abierta hasta registrar resolución, fundamento, fecha de entrega y respaldo.
- **Conservación.** Selecciona una categoría de la versión actual e indica inicio, vencimiento y disposición prevista. Al vencer, documenta la ejecución o justifica una ampliación con fecha futura. Ambas decisiones requieren evidencia. El sistema conserva los vencimientos anteriores.
- **Incidentes.** Selecciona el incidente original del SGSI y los tratamientos afectados. Registra categorías comprometidas, impacto, medidas y decisión de notificación fundada con respaldo. El enlace permite seguir las acciones del incidente original. El registro de la decisión no realiza envíos externos.

## Custodia y operación

Los adjuntos admiten PDF, PNG, JPEG y texto plano de hasta 3 MiB. El disco `private` conserva el contenido cifrado bajo una clave aleatoria en `extension/`. PostgreSQL conserva los metadatos y la relación con el registro. Se verifican tamaño y SHA-256 al guardar y al descargar. Si la transacción revierte, se solicita eliminar su objeto. Los fallos de integridad bloquean la descarga. Las consultas de fichas, decisiones y descargas quedan en la bitácora. Los hitos conservan los cargos vigentes del actor en la empresa cuando existen.

Las migraciones `2026_12_23_070001` y `2026_12_23_070002` se aplican en orden. La segunda verifica los respaldos de la primera antes de transferir su custodia al disco privado. Para restaurar hay que preservar conjuntamente la base, los objetos y la clave de cifrado. La reversión del traslado conserva los objetos privados y recupera el contenido cifrado en la base tras verificarlo.

Quedan abiertas las decisiones institucionales sobre umbrales de aprobación, plazos por clasificación y proveedor del almacenamiento. Antes de producción corresponde validar la restauración con el proveedor elegido, la rotación de claves y la conciliación de posibles objetos huérfanos tras una interrupción del proceso.

## Evidencia de desarrollo y seguridad

Los criterios corresponden a [continuidad](../openspec/changes/roadmap-sgsi/specs/continuidad-negocio/spec.md), [capacitación](../openspec/changes/roadmap-sgsi/specs/capacitacion/spec.md), [cambios](../openspec/changes/roadmap-sgsi/specs/cambios-organizacionales/spec.md) y [privacidad](../openspec/changes/roadmap-sgsi/specs/privacidad/spec.md).

| Comprobación | Resultado observado |
| --- | --- |
| Primer ciclo TDD | Las nueve pruebas HTTP fallaron por rutas ausentes. La suite de Vitest falló al importar las reglas pendientes. Después de implementar pasaron nueve pruebas de Pest con 314 aserciones y cuatro de Vitest. |
| Segundo ciclo TDD | Tres de 19 casos fallaron al perder vínculos desde una vista parcial, registrar material desactualizado y cerrar un cambio con un respaldo dañado. Tras corregirlos pasaron los 19 casos con 472 aserciones. Los siete casos adicionales que pasaron al incorporarlos son regresiones. |
| Tercer ciclo TDD | Fallaron dos pruebas nuevas por ausencia del objeto cifrado en el disco privado y del cargo histórico del autor. Tras implementar pasaron 21 pruebas con 486 aserciones en la base aislada. |
| Regresiones | Pasaron 122 pruebas de identidad, arquitectura HTTP y primera tanda de los módulos. El recorrido de Playwright creó registros en los cuatro módulos tanto en escritorio como en móvil, con comprobación de accesibilidad en la ficha de privacidad. |
| Esquema y análisis | Se ensayó el ciclo de reversión y aplicación del traslado en una base de pruebas sin adjuntos. Con las dos migraciones aplicadas pasaron 29 pruebas de los módulos, privilegios y arquitectura HTTP con 541 aserciones. Pasó Larastan sobre los archivos del módulo y las dos migraciones. |

La [matriz de seguridad del proyecto](../openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md) da contexto a la siguiente selección.

| Referencias | Evidencia local | Pendiente en la instalación |
| --- | --- | --- |
| OWASP A01, MITRE ATT&CK T1078, CIS 6 | Caducidad y revocación, acceso entre filiales, certificados ajenos y exigencia de permisos en todos los tratamientos | Verificar revocación entre nodos y perfiles reales de operación |
| OWASP A04 y A08, MITRE ATT&CK T1565, CIS 3 | Cifrado, alteración del objeto y rechazo de cierre con respaldo dañado | Validar permisos del bucket, copias y recuperación de claves |
| OWASP A09, CIS 8 y 16 | Autoría y cargo históricos, rechazo de identidades enviadas, exclusión de la referencia del titular en bitácora | Aprobar retención y supervisar alertas en producción |

Pest usa la base aislada `tayka_test` de [phpunit.xml](../phpunit.xml). Espera a que termine cualquier otra ejecución que use esa base. Para repetir la verificación se usan las [comprobaciones locales](../README.md#comprobaciones-locales) y los archivos [Pest](../tests/Feature/Extension/ExtensionTest.php), [Vitest](../tests/frontend/extension.test.ts) y [Playwright](../tests/browser/extension.spec.ts). La ejecución individual de Pest usa una base PostgreSQL desechable con prefijo `tayka_test` y un disco de pruebas independiente.

```sh
docker compose exec -T web vendor/bin/pest tests/Feature/Extension
docker compose run --rm --no-deps -T node node --run test -- tests/frontend/extension.test.ts
```
