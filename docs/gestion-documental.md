# Biblioteca documental del SGSI

Antes de incorporar archivos oficiales, sigue la [guía de custodia](custodia-documental.md) para cotejar originales y preparar una referencia firmada fuera de la instalación.

Abre **Cumplimiento → Biblioteca** para gestionar políticas, procedimientos y versiones. Para [presentar o corregir un respaldo solicitado](manual/05-documentos.md#presentar-revisar-y-corregir-una-evidencia), abre **Evidencias**.

Las pestañas disponibles en Biblioteca dependen de tus permisos.

- **Mis lecturas** reúne las versiones vigentes que puedes consultar y las lecturas que debes confirmar.
- **Documentos** reúne políticas, procedimientos y anexos. Aquí se crean versiones y se consulta su vigencia e historial. Una versión publicada y vigente puede asociarse a la evaluación de varios controles.
- **Aprobaciones e impacto**, en **Ver versión**, reúne los votos, la revisión periódica y las referencias afectadas. Los avisos enlazan a la versión correspondiente.
- **Plantillas** permite preparar el diseño que compartirán los documentos del mismo tipo.

Si activaste el [SGSI común](alcance-grupo.md), la nueva versión guarda el nombre de grupo que tenía al crearla. Se utiliza en su ficha y en las exportaciones Word y PDF del contenido editable. Las versiones anteriores a esta función conservan el comportamiento de sus plantillas. Los archivos originales y las copias ya emitidas permanecen intactos. La distribución y la confirmación de lectura se definen por separado.

Para trabajar con documentos de un SGSI existente, consulta el [recorrido de incorporación, evaluación y actualización local](incorporacion-y-evaluacion-sgsi.md).

## Diseñar una plantilla

En **Cumplimiento → Biblioteca → Plantillas** puedes buscar un modelo por nombre y filtrar por tipo. Abre su miniatura para verlo. El oficial de seguridad (OSI) puede personalizarlo para toda la organización. Las personas con permiso de gestión de procedimientos pueden consultar y utilizar los modelos de ese tipo.

| Tipo documental | Modelos incluidos |
| --- | --- |
| Política | Política |
| Procedimiento | Procedimiento, Instrucción técnica, Manual y Acta de comité |
| Anexo | El OSI puede crear una plantilla propia desde **Nueva plantilla**. |

Los cinco modelos iniciales están disponibles incluso sin datos de demostración. El tipo determina el circuito documental y la distribución.

Al actualizar, la galería retira los modelos de fábrica Registro, Informe de auditoría, Informe de riesgos, Declaración de aplicabilidad y Plan de tratamiento. Las plantillas propias y las personalizadas se conservan. Si un documento usaba un modelo retirado, puedes seguir consultándolo, exportándolo y creando versiones a partir de la anterior.

Para actualizar una instalación anterior, espera a que terminen las cargas de documentos y aplica la migración durante una pausa de edición. Revertirla vuelve a habilitar los modelos vinculados, pero no repone los originales eliminados sin uso.

1. Pulsa **Duplicar** en un modelo para crear una variante, **Nueva plantilla** para empezar en blanco o **Editar** para publicar una revisión del diseño. Define un nombre reconocible y el tipo de documento.
2. En **Página y tipografía**, selecciona A4 o Carta, orientación, márgenes de 15 a 35 mm, fuente base, tamaño y color de títulos.
3. En la parte superior o inferior de la hoja, pulsa **Editar encabezado** o **Editar pie de página**. Puedes cambiar el texto y el formato de cada bloque por separado. El panel lateral **Encabezado y pie** también permite editar el texto.
4. En **Logo de la organización** elige si se incluye la [imagen de la organización](#configurar-el-logo-de-la-organización). También puedes [mover el logo desde la hoja](#mover-el-logo-en-la-hoja). Los ajustes laterales reflejan los cambios.
5. Usa **Secciones protegidas** para incluir un aviso obligatorio antes o después del cuerpo. Solo el OSI puede cambiar esos avisos en el modelo. El autor de un documento puede adaptar el encabezado, el cuerpo y el pie de su copia.
6. Abre **Vista previa PDF** para comprobar los saltos y los márgenes con datos de ejemplo. Si el navegador no muestra el PDF integrado, pulsa **Abrir PDF**. Regresa con **Volver al diseño** y pulsa **Guardar plantilla** o **Guardar revisión**.

**Historial** muestra fecha y autor. Puedes consultar o duplicar una revisión anterior. Si otra sesión ya guardó una revisión, pulsa **Guardar como copia** para conservar tu trabajo en una plantilla independiente. El navegador advierte si intentas recargar el diseñador con cambios pendientes. Los documentos existentes conservan su revisión del diseño. El campo **Organización** usa el nombre que se guardó en la versión. Si no se guardó un nombre, toma el del grupo actual y, a falta de este, muestra «Organización». La imagen se resuelve al generar cada copia. Las emisiones anteriores se conservan.

## Editar el encabezado o el pie de página

En cada bloque puedes escribir hasta 180 caracteres. Elige fuente, tamaño de 8 a 14 puntos, color, alineación, negrita y cursiva. El formato se aplica a todo el bloque. Pulsa **Terminar** para volver a ver el resultado en la hoja. Para conservar los cambios, guarda la plantilla o el borrador.

- **Insertar campo** coloca el dato en el cursor o sustituye la selección. Puedes insertar la organización, título, código, versión, vigencia, aprobador o historial. Este último resume la versión actual y hasta cinco publicaciones previas.
- **Página actual** y **Total de páginas** se calculan en Word y PDF. La hoja continua muestra puntos suspensivos en su lugar. Markdown con plantilla conserva el texto sin numeración automática.
- En un **documento con plantilla**, puedes modificar o vaciar cada bloque para esa versión. **Restaurar** recupera el texto y formato de ese bloque en la revisión original, sin alterar el cuerpo, el otro bloque ni el modelo compartido. Si el bloque contiene el logo de la organización, borrar el texto conserva la imagen.

Si el texto es largo o comparte espacio con el logo, comprueba el PDF. Puede reducir el tamaño de la letra para ajustarlo al margen. Si queda poco espacio, acorta el texto o aumenta el margen superior o inferior de la plantilla.

## Mover el logo en la hoja

Selecciona la imagen o pulsa **Mover logo**. Los controles también se abren al editar el encabezado o el pie que contiene la imagen.

1. Elige **Encabezado** o **Pie de página** para repetir el logo en cada página de Word o PDF. **Antes del contenido** y **Después del contenido** lo muestran una sola vez.
2. Arrastra el logo horizontalmente o usa los botones de izquierda, centro y derecha. El texto mantiene su propia alineación.
3. En el encabezado y el pie puedes elegir **Encima del texto**, **Debajo del texto** o **Junto al texto**. En este último caso, el logo comparte la fila con la leyenda y queda a uno de sus lados. Si lo centras, vuelve a situarse encima. En Markdown algunos lectores muestran los dos elementos apilados.
4. Ajusta el ancho de referencia entre 40 y 320 px. La imagen conserva sus proporciones y se reduce si el espacio del margen lo requiere. Pulsa **Listo** para cerrar los controles y guarda la plantilla o el borrador.

En un documento, **Restaurar** en el panel del logo recupera la posición y el tamaño del modelo sin cambiar el texto. Los ajustes quedan en esa versión. El OSI decide si la plantilla incluye la imagen y administra el archivo compartido desde Organización.

## Salir sin guardar

Pulsa **Cancelar** junto a **Guardar** en la plantilla o en el documento. Confirma para cerrar y descartar lo escrito. Si rechazas la confirmación puedes seguir editando. La equis, la tecla Escape y un clic fuera de la ventana piden la misma confirmación cuando hay cambios pendientes. Durante el guardado hay que esperar a que termine la operación.

## Control de versiones y clasificación

Cada documento con plantilla incluye una tabla debajo del título. La primera fila corresponde a la versión abierta. Las demás muestran sus publicaciones anteriores, de la más reciente a la más antigua. Los números identifican versiones del documento, independientemente de las revisiones del diseño.

| Columna | Cómo se completa |
| --- | --- |
| Versión | Tayka GRC asigna el número al guardar. |
| Elaboró | La cuenta que creó esa versión. En el diseñador aparece «Por asignar». |
| Aprobó | La cuenta que registró la aprobación. Una observación deja la aprobación pendiente. |
| Fecha de aprobación | El día en que se aprobó, aunque se publique después. |
| Clasificación de la información | Elige Pública, Interna, Confidencial o Restringida junto al selector de plantilla. Puedes dejarla «Sin clasificar». |

Al crear una nueva versión, revisa la clasificación sugerida. Puedes cambiarla sin afectar las anteriores. La aprobación comienza pendiente en cada versión. Si faltan datos de una aprobación histórica, la tabla indica «Sin registrar».

La clasificación es una etiqueta informativa. Para restringir la lectura, configura los [destinatarios y permisos](#elegir-quién-lee-y-quién-debe-confirmar). Si personalizaste el pie de página, verifica que coincida con el nivel elegido. Los modelos de fábrica usan un pie con la paginación.

La tabla se incorpora a Word, PDF y **Markdown con plantilla**. El **Markdown original** conserva únicamente el cuerpo guardado. Las copias ya emitidas se conservan.

## Redactar con un modelo

1. Pulsa **Usar** en una plantilla o elígela en **Documentos → Crear documento → Editor visual**. Indica título, empresa, vigencia y [clasificación](#control-de-versiones-y-clasificación). El selector solo ofrece modelos compatibles con el tipo elegido.
2. Sustituye las instrucciones del modelo. Aplica títulos, negrita, cursiva, subrayado, tachado, fuentes, tamaño, color, alineación, interlineado, listas, citas, separadores o saltos de página. **Insertar campo** coloca un dato de la ficha en el cuerpo.
3. Arrastra una imagen local al punto del documento donde deba aparecer o usa **Imagen**. Selecciónala para escribir su descripción, cambiar el ancho de 40 a 640 px, moverla entre bloques o alinearla. Se aceptan PNG o JPEG de hasta 1 MiB y 2048 px por lado. El editor los convierte a PNG y comprueba el tamaño de la representación integrada. El guardado se habilita cuando termina de procesar la imagen.
4. Inserta una **Tabla**. Selecciona sus celdas para cambiar bordes, combinar o separar celdas, añadir o quitar filas y columnas. El límite es de 12 columnas y 1000 celdas por tabla. El contenido visual admite hasta 4 MiB de JSON, incluidas las imágenes codificadas. La fuente Markdown está sujeta a su propio límite de 256 KiB.
5. Revisa las opciones de distribución y pulsa **Guardar borrador**. Solo se guarda el diseño activo. Si alternas entre plantillas, cada una conserva sus cambios mientras el formulario está abierto. **Nueva versión** recupera la revisión de plantilla, el cuerpo y las personalizaciones del encabezado y pie de la versión de partida. Al elegir otro modelo se conserva el cuerpo de partida y se usan las franjas de ese modelo.

Para conservar un archivo Word o PDF recibido, sigue el [flujo de adjuntos](#reunir-copias-dispersas). Su transcripción permite recuperar el texto, sin importar la maquetación como plantilla.

Abre **Ver versión** y consulta **Vista previa PDF** para comprobar la paginación antes de emitir una copia. La vista de diseño presenta una hoja continua. Word puede redistribuir el texto según las fuentes disponibles. PDF usa las familias locales DejaVu Sans, Serif y Sans Mono. Las vistas previas no generan una emisión.

| Opción para documentos con plantilla | Resultado |
| --- | --- |
| **Exportar Word** | DOCX editable con estilos, tablas, imágenes y secciones corporativas. |
| **Exportar PDF** | Documento paginado con la disposición de impresión. |
| **Markdown con plantilla** | Texto con campos resueltos e imágenes integradas en HTML. Los lectores de Markdown pueden omitir las imágenes, el estilo, la paginación o la combinación de celdas. |
| **Markdown original** | Fuente generada desde el cuerpo de la versión, con texto alternativo para las imágenes. El ZIP incluye esta fuente y la copia de Word o PDF. |

## Crear una política o un procedimiento

1. En **Documentos**, busca el título o el identificador. Si la ficha ya existe, abre **Nueva versión** para mantener el historial.
2. Para dar de alta una ficha, pulsa **Crear documento**. Indica título y tipo. En el modo por empresa elige también la empresa de registro. En el modo común verás el nombre del grupo. El oficial gestiona las políticas y los anexos. Las personas autorizadas también pueden gestionar procedimientos.
3. Para redactar sin plantilla, elige **Sin plantilla · Markdown** en **Editor visual**. Selecciona el texto para aplicar **Negrita** o **Cursiva**. Usa **Encabezado** para cada sección, **Lista** para requisitos y **Numeración** para pasos. Puedes deshacer y rehacer cambios.
4. Para crear una tabla, pulsa **Tabla**, elige las columnas y las filas de datos y pulsa **Insertar tabla**. La primera fila contiene los encabezados. Al seleccionar una celda aparecen opciones para modificar filas y columnas. También puedes pegar un rango rectangular con tabulaciones entre columnas y una línea por fila.
5. Anota el origen o el motivo del cambio. Esta nota es interna y queda fuera de las copias exportadas. Indica cuándo comienza la vigencia y revisa la distribución antes de guardar.
6. Pulsa **Guardar borrador**. Cada guardado crea una versión numerada. No hay guardado automático. Si vuelves a abrir la ficha, puedes continuar desde la última versión y usar **Ver cambios** para comparar el texto antes de guardar.

La aplicación conserva el contenido en Markdown. **Ver Markdown** e **Importar Markdown** son opcionales. La importación acepta archivos UTF-8 con extensión `.md` o `.markdown` de hasta 256 KiB. Se solicita confirmación antes de sustituir texto. Cambiar de vista conserva la fuente. Al editar visualmente, el editor puede normalizar la sintaxis y el formato de origen. Si un archivo importado es demasiado complejo para el editor visual, puedes simplificarlo en origen y volver a importarlo.

## Reunir copias dispersas

Antes de publicar, contrasta la aprobación, fecha de vigencia y contenido de cada copia con el cargo que corresponda. Una fecha de modificación reciente por sí sola no acredita la aprobación.

- Guarda el original que necesites conservar con **Adjuntar archivo**. Puedes adjuntar DOCX, PDF, TXT, CSV, XLSX, JPG o PNG de hasta 10 MB. Cada versión contiene un original o un texto editable.
- Para consultar un DOCX o un PDF, [genera una transcripción](#transcribir-un-word-o-pdf). Si necesitas redactar otra edición, elige **Usar en nueva versión** desde la transcripción revisada. Usa **Consultar original** para cotejar las diferencias. Para conservar tablas como celdas puedes pegar un rango tabulado.
- Registra en la nota qué original contrastaste y qué diferencias resolviste. Si dos copias difieren, acuerda el contenido con el responsable antes de enviarlo a revisión.
- El sistema rechaza otra ficha con título equivalente, tipo y empresa de registro iguales. Revisa manualmente los originales con nombres distintos. Si tienes un Word y un PDF firmado, comprueba que coincidan y conserva la copia firmada. La aplicación todavía no empareja dos originales dentro de una misma versión ni verifica firmas externas.

Si otra persona guardó una versión mientras trabajabas, Tayka GRC rechaza la edición desactualizada, incluso al adjuntar un archivo. Conserva tu texto antes de cerrar, abre la última versión y vuelve a integrar los cambios que correspondan.

## Transcribir un Word o PDF

En **Biblioteca → Documentos**, filtra por **Disponibilidad**. Cada etiqueta corresponde a una versión y es independiente de su aprobación y vigencia.

| Disponibilidad | Cómo abrir el contenido |
| --- | --- |
| **Transcrito** | Pulsa el título para abrir la hoja de lectura. |
| **Solo archivo** | Descarga el original. En Word y PDF, **Transcribir y leer** genera la copia bajo demanda si tienes permiso. |
| **Lectura directa** | Pulsa el título para leer el contenido que ya está disponible. |
| **Archivo dañado** | Consulta la ficha y solicita la revisión del original. |

1. Comprueba el número de versión. **Ver versión** abre su ficha de gestión. Para otras versiones, abre el historial.
2. Al leer se aplica la plantilla activa del tipo documental, con sus franjas, logo y control de versiones. La plantilla aporta el diseño y el archivo aporta el cuerpo. Si falta una plantilla compatible, se usa una hoja neutra.
3. En **Cotejar con el original** revisa las advertencias y el texto recuperado de las franjas de Word. Usa **Descargar original** para comprobar imágenes, notas, cifras y paginación. La [descarga Markdown](#configurar-el-logo-de-la-organización) corresponde a la revisión seleccionada y puede simplificar las tablas.
4. En la revisión más reciente, usa **Corregir texto** para editar visualmente y **Guardar corrección** para añadir una revisión con autor y fecha. Si alguien guardó antes, conserva tus cambios y vuelve a abrir la ficha. Al abrir una extracción automática anterior se recupera la estructura del DOCX verificado sin otra subida. Se respetan las correcciones ya guardadas.
5. Para trabajar sobre la última versión con una plantilla compatible, elige **Usar en nueva versión**. Puedes cambiar entre plantillas del mismo tipo sin perder el cuerpo transcrito. Guarda el borrador cuando hayas terminado. El original conserva su huella y sus aprobaciones.

La transcripción pertenece a una sola versión. Las personas que pueden leerla en **Mis lecturas** también pueden consultar la transcripción disponible. Se comprueban los permisos de la versión y la integridad de la fuente al servir el texto y las descargas. Al retirar el acceso se bloquean las consultas posteriores. Las solicitudes de evidencia quedan fuera de este flujo de Biblioteca.

| Original | Qué conviene revisar |
| --- | --- |
| Word DOCX | Se recuperan títulos, énfasis, listas, tablas con celdas combinadas y varios párrafos por celda. Los colores se adaptan a la plantilla. Los enlaces conservan el texto visible. Comprueba encabezados, notas, numeración y celdas combinadas. Para Word antiguo (.doc), prepara un DOCX antes de adjuntarlo. |
| PDF con texto | Cada página queda numerada en Markdown. Los bloques de texto conservan espacios para facilitar el cotejo de columnas. Las tablas requieren revisión antes de editarlas como celdas. |
| PDF con páginas escaneadas | Las páginas sin texto se señalan en la extracción parcial. Si ninguna tiene texto extraíble, se informa que puede hacer falta OCR y se conserva solo el original. Una imagen junto a un pie de página puede requerir revisión aunque se recupere ese pie. |

La salida admite hasta 256 KiB de Markdown UTF-8 y el PDF hasta 1.000 páginas. Ante un error de formato, protección o límites de procesamiento, revisa el original y prepara una copia de trabajo legible. Conserva el original como referencia. Una corrección manual mantiene las advertencias de la extracción inicial.

## Revisar, publicar y retirar

| Paso | Qué cambia |
| --- | --- |
| **Enviar a revisión** | El borrador se presenta a la persona autorizada para decidir. |
| **Solicitar cambios** | Se registra el comentario. Usa **Crear versión corregida** para conservar la observación junto al historial. |
| **Aprobar** | Se registra la decisión y se avisa a los lectores. La publicación se realiza por separado. |
| **Publicar versión** | La versión aparece en la biblioteca cuando comienza su vigencia. Si la fecha es futura, los lectores siguen viendo la anterior mientras esté vigente. |
| **Retirar versión** | Se retira el acceso ordinario a esa publicación y se conserva su historial. |

Solo se puede tramitar la última edición de trabajo. Crear un borrador conserva las publicaciones vigentes y programadas. Las evaluaciones mantienen el vínculo con la versión exacta que usaron. En la ficha aparecen las evaluaciones que tienes permiso de consultar.

## Definir la vigencia

**Vigente desde** indica la primera fecha en que podrá leerse la versión publicada. **Vigente hasta** es opcional. Déjalo en blanco para guardar **Sin vencimiento**. En ese caso la publicación sigue vigente hasta que se sustituya o retire. Si indicas una fecha final, debe ser igual o posterior tanto a la fecha inicial como al día de hoy. Revisa ambas fechas al crear una versión nueva.

## Elegir quién lee y quién debe confirmar

Para compartir una política o un anexo con toda la organización, selecciona **Acceso al publicar → Toda la organización**. Se incluye a las cuentas internas habilitadas con contratación o asignación vigente en cualquiera de las sociedades. Los auditores externos y las cuentas de arranque quedan excluidos de esta vía.

El acceso restringido es la opción inicial. Comprueba el valor al preparar una versión nueva porque el formulario parte de la distribución anterior. Los permisos individuales se gestionan por documento y se revisan en **Accesos individuales al documento**. Los procedimientos conservan el acceso por permisos.

En **Confirmación de lectura**, elige **Solo avisar** para enviar el aviso sin pedir una constancia. Si eliges **Requerir confirmación**, revisa dos datos.

- **Días para confirmar la lectura** indica cuántos días corridos tiene cada persona para dejar constancia. El plazo empieza cuando la versión ya está publicada y vigente y la persona tiene acceso y cumple los filtros. Con 10 días, si cumple esas condiciones el 3 de abril, tiene hasta el 13 de abril. La vigencia del documento se mantiene.
- **¿Quién debe confirmar la lectura?** incluye a todos los lectores si dejas los filtros en «Todas» o «Todos». Cuando eliges empresa, área o cargo se deben cumplir todos los filtros elegidos. Por ejemplo, si eliges el área de Finanzas y el cargo de Analista, solo los analistas de Finanzas con acceso deben confirmar. El resto de los lectores conserva su acceso.

Para dejar constancia, abre **Mis lecturas** y pulsa **Confirmar mi lectura**. Los gestores consultan pendientes y confirmaciones desde la versión.

## Leer sin descargar

En **Biblioteca → Documentos**, pulsa el título para leer la última versión disponible. Si hay un borrador y una versión vigente anterior, busca **Vigente** en la columna **Estado** para abrir la publicación.

El título, **Ver versión** e **Historial** abren la misma ventana centrada. El título abre la lectura ampliada. **Ver versión** muestra una vista previa que ocupa hasta el 45 % de la altura de la pantalla. **Historial** abre la cronología desplegada encima del contenido. En todos los casos puedes abrir o cerrar el historial al principio de la ficha.

La hoja respeta el ancho, la orientación y los márgenes laterales de la plantilla cuando hay espacio. En móvil se adapta a la pantalla. Para comprobar los saltos de página, usa **Vista previa PDF**.

Pulsa **Maximizar** junto a la X para que el lector ocupe toda la ventana del navegador. Al maximizar desde el inicio de la ficha con el documento cargado y el historial cerrado, verás la primera hoja. Desplázate hacia arriba para consultar el historial o las descargas. **Restaurar** devuelve la ventana a su tamaño anterior. Puedes usar ambos botones con Tab e Intro. La X y Escape cierran el lector.

**Ampliar vista** y **Reducir vista** ajustan solo la vista previa dentro de la ficha. En la vista compacta, desplázate por el documento con el ratón o sitúate en la vista previa con Tab y pulsa Av Pág. Puedes cambiar el tamaño sin volver a descargar la versión.

En **Mis lecturas**, selecciona **Leer documento**. La confirmación de lectura es una acción aparte. Desde un control, un contrato o una respuesta de debida diligencia, el icono de libro abre la versión exacta vinculada. Al preparar una nueva versión, **Consultar original** permite volver al borrador con los cambios intactos.

Tayka GRC presenta los documentos Markdown con formato y tablas. También muestra los documentos de texto plano UTF-8 de hasta 256 KiB tal como se guardaron. Para Word DOCX y PDF con transcripción disponible, pulsa el título en **Documentos** o **Ver transcripción** en **Mis lecturas**. La transcripción se muestra dentro de la misma ventana. **Historial de transcripción** sirve para consultar las correcciones del texto de esa edición. Los originales se pueden descargar con los permisos correspondientes.

## Consultar el historial de cambios

Pulsa **Historial** en la fila o despliega **Historial de cambios** al principio de la ficha. La cronología empieza por la versión más reciente. **En pantalla** identifica la que estás consultando. **Vigente** identifica la publicación aplicable hoy. Puedes abrir otra edición con **Ver versión** y volver al listado con tus filtros.

Cada entrada reúne la fecha de creación, el elaborador, el formato y la nota registrada. Si se aprobó, se indica el aprobador y la fecha disponible. Las diferencias de formato, vigencia y acceso se calculan entre versiones consecutivas visibles. Puedes abrir cada versión del historial para consultar su contenido. En **Ver controles** se agrupan las evaluaciones vinculadas a cada versión. El historial de correcciones de una transcripción se consulta dentro de la transcripción.

## Configurar el logo de la organización

El oficial de seguridad (OSI) configura un único logo para todas las empresas. Puede hacerlo incluso antes de registrar la primera sociedad.

1. Abre **Organización → Empresas → Configurar logo**.
2. Elige un PNG o JPEG de hasta 2 MiB y 4096 píxeles por lado. Para conservar un fondo transparente, usa PNG.
3. Selecciona **Izquierda**, **Centro** o **Derecha** y ajusta el **Ancho de referencia** entre 40 y 320 px. El valor inicial es 160 px a la izquierda. La vista previa conserva las proporciones y reduce la imagen si la altura supera 320 px.
4. Pulsa **Guardar logo**. Para cambiar la posición o el tamaño, vuelve a abrir la configuración y deja el campo de archivo vacío. Para sustituirlo, selecciona otra imagen. **Quitar logo** pide confirmación antes de retirarlo de las futuras descargas.

| Descarga sin plantilla | Resultado |
| --- | --- |
| **Exportar Word** | La imagen queda incorporada antes del título en la primera página del DOCX. Puedes abrirlo sin conexión. |
| **Descargar Markdown con logo** | La copia termina en `-con-logo.md` e incluye la imagen en HTML antes del texto. También está disponible para cada revisión de una transcripción. |
| **Markdown original** o **Markdown sin logo** | Entrega la fuente exacta de la versión o el texto de la revisión elegida. Es la opción recomendada para volver a importar el contenido al editor. |
| **Descargar original** y **Exportar PDF** | Los archivos adjuntos y las exportaciones PDF se conservan sin cambios. |

Algunos lectores de Markdown bloquean las imágenes integradas o ignoran la alineación. Si necesitas conservar la presentación al compartir el documento, usa la exportación Word. Si el OSI cambia el logo mientras tienes una ficha abierta, vuelve a abrirla para actualizar las opciones de descarga.

## Descargar una copia

Para una versión redactada en Markdown sin plantilla, elige Word, PDF o Markdown. Si la organización no tiene logo, **Descargar Markdown** entrega la fuente exacta. En **Mis lecturas**, pulsa primero **Leer documento**. Para obtener las dos representaciones juntas, marca **Incluir el Markdown original en un ZIP** antes de elegir Word o PDF. Recibirás la fuente exacta y el ejemplar emitido en ese formato. La tabla en Word es editable.

La primera emisión conserva el ejemplar cifrado, su huella, la huella de la fuente, el formato, el autor de la emisión, la fecha, el estado, la etiqueta y la vigencia. La copia Word también distingue la imagen, su posición y sus dimensiones. Mientras coincidan estas condiciones, la descarga individual y la del ZIP entregan el mismo ejemplar. Un cambio de presentación conserva las emisiones anteriores y las aprobaciones. El límite por ejemplar es de 10 MiB. Cada entrega comprueba los permisos y la integridad de ambos archivos.

Las copias muestran los rótulos de enlaces e imágenes sin cargar recursos externos. El código Mermaid se conserva como texto. La representación de diagramas queda pendiente. Si el documento excede los límites de composición, descarga el Markdown o simplifica el contenido. Las exportaciones admiten hasta 12 columnas y 1000 celdas en total. Desde siete columnas se usa orientación horizontal. Una celda que supera el alto útil de una página puede impedir la exportación a PDF.

Una copia descargada refleja el estado al momento de la descarga. Para consultar la versión actual, vuelve a la biblioteca.

## Verificación local

Consulta los [criterios de plantillas](../openspec/changes/plantillas-documentales/specs/plantillas-documentales/spec.md), el [recorrido de diseño y descarga](../tests/browser/ciclo-plantillas.spec.ts), la [especificación del editor](../openspec/changes/gestion-documental-markdown/specs/documentos-evidencias/spec.md), los [criterios de transcripción y emisión](../openspec/changes/incorporacion-y-consulta-del-sgsi/specs/representaciones-documentales/spec.md), los [criterios del logo de la organización](../openspec/changes/logo-grupo-documentos/specs/logo-grupo-documentos/spec.md), los [recorridos en escritorio](auditoria/flujos-escritorio.md) y las [comprobaciones de acceso e integridad](auditoria/seguridad.md#biblioteca-documental).
