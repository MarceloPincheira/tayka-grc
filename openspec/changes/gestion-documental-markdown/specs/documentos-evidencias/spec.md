## ADDED Requirements

### Requirement: Registro documental y edición

El sistema SHALL conservar un historial por documento y permitir redactar políticas, procedimientos y anexos en Markdown, editar a partir de la última versión y comparar cambios antes de guardar.

#### Scenario: Dos ediciones simultáneas
- **WHEN** se guardó otra versión desde la apertura del editor
- **THEN** se rechaza la base antigua sin reemplazar contenido ni publicar cambios.

#### Scenario: Documento utilizado en una evaluación
- **WHEN** se crea una nueva versión
- **THEN** la evaluación mantiene la versión exacta y sus referencias solo se muestran a quienes pueden consultar el control y la versión.

### Requirement: Biblioteca y distribución interna

El sistema SHALL distinguir la audiencia de cada publicación del conjunto obligado a confirmar su lectura.

#### Scenario: Difusión interna
- **WHEN** el oficial habilita explícitamente la difusión de una política o anexo
- **THEN** las cuentas internas habilitadas con vínculo vigente de cualquier sociedad pueden consultar la versión publicada y vigente, sin habilitar el historial ni dar acceso por esta vía a auditores externos.

#### Scenario: Publicación posterior
- **WHEN** se trabaja sobre otra versión o se programa para más adelante
- **THEN** la versión vigente sigue siendo la referencia de lectura durante su vigencia.

### Requirement: Exportación de documentos controlados

El sistema SHALL permitir la descarga del Markdown y generar DOCX y PDF identificando la versión y su estado.

#### Scenario: Exportación
- **WHEN** se solicita una copia de una versión Markdown
- **THEN** se verifica el permiso y la integridad, se compone el documento sin recursos externos y se comprueba el acceso antes de entregar la copia y registrar la operación.

### Requirement: Redacción visual sin sintaxis

El sistema SHALL iniciar en un editor WYSIWYG para las versiones editables. La fuente persistida es Markdown UTF-8 y se mantiene disponible para importación, descarga y consulta avanzada.

#### Scenario: Redacción con formato sin conocer Markdown
- **WHEN** una persona autorizada escribe texto y usa los botones de encabezado, negrita, cursiva y listas
- **THEN** ve el resultado mientras edita, puede deshacer y rehacer, y al guardar y volver a abrir recupera el contenido formateado sin escribir sintaxis.

#### Scenario: Edición de una versión existente
- **WHEN** se elige nueva versión o se atiende una observación
- **THEN** se recupera el contenido de la última versión editable, se identifica su número y se pueden comparar los cambios antes de guardarlos como nuevo borrador.
- **AND** cerrar con cambios sin guardar requiere confirmación y los errores conservan el trabajo.

#### Scenario: Código y contenido no confiable
- **WHEN** se importa un archivo con HTML, enlaces, imágenes o un bloque de código etiquetado como mermaid
- **THEN** el contenido no ejecuta scripts ni solicita recursos de red, el bloque se conserva como código y cambiar de vista sin editar conserva la fuente.
- **AND** la importación que sustituye texto requiere confirmación. El renderizado de diagramas queda para una evolución futura.

### Requirement: Tablas en el ciclo documental

El sistema SHALL permitir insertar tablas desde la barra de herramientas, modificar celdas visualmente, añadir filas y columnas y pegar datos tabulados.

#### Scenario: Tabla de responsabilidades
- **WHEN** se inserta una tabla, se escriben sus encabezados y se guarda el documento
- **THEN** al reabrirlo se conservan las filas y columnas, las tildes y los caracteres de separación dentro de una celda.
- **AND** la tabla exportada a Word es editable y en PDF mantiene sus encabezados y distribución sin perder columnas.

#### Scenario: Límites de formato
- **WHEN** un documento supera la capacidad de exportación del formato elegido
- **THEN** se informa la causa y se ofrece descargar la fuente, sin generar una copia truncada.

### Requirement: Gestión documental del grupo

El sistema SHALL presentar una ficha por documento con identificador estable, tipo, sociedad de registro, versiones, estado, vigencia y usos visibles. La aprobación, la publicación y la vigencia son hitos distintos.

#### Scenario: Consolidación de copias previas
- **WHEN** se intenta registrar otra ficha del mismo tipo con el mismo título normalizado y sociedad
- **THEN** se dirige a la ficha existente sin fusionar automáticamente archivos. Se puede conservar el original y consignar una nota de origen o cambios en el borrador siguiente.
- **AND** no se expone la nota a los lectores ni en los documentos exportados.

#### Scenario: Altas y bajas en la organización
- **WHEN** el oficial elige difundir al grupo una política o anexo
- **THEN** se consideran las cuentas internas habilitadas con contratación o asignación vigente, incluso en otra sociedad. Se excluyen cuentas de arranque y auditores externos de esta vía.
- **AND** la lectura ordinaria respeta las fechas de incorporación y fin del vínculo y la confirmación se calcula de manera independiente por versión.

#### Scenario: Borrador sustituido durante la revisión
- **WHEN** se confirma una nueva versión del mismo documento mientras otra sigue en borrador, revisión o aprobada sin publicar
- **THEN** la anterior queda en el historial sin poder enviarse a revisión, aprobarse o publicarse por error, incluso si otro gestor conservaba la página abierta.
- **AND** los controles, las publicaciones programadas y la versión vigente no se modifican por el solo hecho de guardar.

#### Scenario: Modificar texto junto a un diagrama
- **WHEN** se cambia un párrafo en el editor visual de un documento que contiene código Mermaid
- **THEN** el bloque conserva la etiqueta de lenguaje y el código como texto inerte al guardar y volver a abrir.

#### Scenario: Guardado visible y datos estables en escritorio
- **WHEN** se edita un documento desde una pantalla de 1280 × 720 o de 1440 × 900 y se buscan destinatarios
- **THEN** el botón de guardado permanece visible en el diálogo y se conservan las fechas, el plazo y los destinatarios seleccionados.
- **AND** se distingue el guardado del borrador de la publicación, y la barra de acciones no tapa campos enfocados.

#### Scenario: Carga de un original desde una ficha que cambió
- **WHEN** se elige adjuntar un archivo al crear la siguiente versión de un documento
- **THEN** se conserva la misma versión de partida que en el editor visual y se comprueba al iniciar y al confirmar la carga.
- **AND** si falta la referencia o se confirmó otra versión, la carga no sustituye el último borrador ni modifica los lectores. El gestor recibe un aviso para revisar la versión actual.

#### Scenario: Acceso directo a la biblioteca desde el menú
- **WHEN** una persona autorizada abre Biblioteca desde el menú
- **THEN** llega a Mis lecturas y la navegación identifica Biblioteca como sección activa. Al volver a Solicitudes se identifica Evidencias.
- **AND** el menú del oficial conserva los destinos anteriores, con la primera y la última opción visibles a 1280 × 720. La revisión visual distingue las capturas de Biblioteca y Evidencias.

### Requirement: Cálculo de pendientes por lote

El sistema SHALL resolver los permisos y plazos de lectura de la biblioteca por lotes, manteniendo las decisiones individuales de la política de acceso y sin conservar permisos entre peticiones.

#### Scenario: Pendientes de varias publicaciones y sociedades
- **WHEN** el oficial consulta documentos vigentes con confirmación y hay varias cuentas internas
- **THEN** el cálculo evita una consulta por cada par de cuenta y versión. Con doce cuentas y seis políticas o anexos vigentes la consulta de la biblioteca del oficial se mantiene por debajo de 40 consultas SQL.
- **AND** cada plazo y destinatario coincide con la consulta individual tras aplicar permisos por empresa, ficha, cargo y área, afiliación, fecha de incorporación, revocaciones y lecturas ya realizadas.
- **AND** se comprueban de nuevo los permisos al descargar, exportar o confirmar una lectura.
