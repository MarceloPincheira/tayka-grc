# Biblioteca documental del SGSI

En el menú **Biblioteca** se abre **Mis lecturas**, con los documentos vigentes que puedes consultar. Para redactar, revisar o publicar, abre **Documentos**. Estas opciones dependen de los permisos de tu cuenta.

Para trabajar con documentos de un SGSI existente, consulta el [recorrido de incorporación, evaluación y actualización local](incorporacion-y-evaluacion-sgsi.md).

## Crear una política o un procedimiento

1. En **Documentos**, busca el título o el identificador. Si la ficha ya existe, abre **Nueva versión** para mantener el historial.
2. Para dar de alta una ficha, pulsa **Crear documento**. Indica título, empresa de registro y tipo. El oficial gestiona las políticas y los anexos. Las personas autorizadas también pueden gestionar procedimientos.
3. Escribe en **Editor visual**. Selecciona el texto para aplicar **Negrita** o **Cursiva**. Usa **Encabezado** para cada sección, **Lista** para requisitos y **Numeración** para pasos. Puedes deshacer y rehacer cambios.
4. Para crear una tabla, pulsa **Tabla**, elige las columnas y las filas de datos y pulsa **Insertar tabla**. La primera fila contiene los encabezados. Al seleccionar una celda aparecen opciones para modificar filas y columnas. También puedes pegar un rango rectangular con tabulaciones entre columnas y una línea por fila.
5. Anota el origen o el motivo del cambio. Esta nota es interna y queda fuera de las copias exportadas. Completa el período de vigencia y revisa la distribución antes de guardar.
6. Pulsa **Guardar borrador**. Cada guardado crea una versión numerada. No hay guardado automático. Si vuelves a abrir la ficha, puedes continuar desde la última versión y usar **Ver cambios** para comparar el texto antes de guardar.

La aplicación conserva el contenido en Markdown. **Ver Markdown** e **Importar Markdown** son opcionales. La importación acepta archivos UTF-8 con extensión `.md` o `.markdown` de hasta 256 KiB. Se solicita confirmación antes de sustituir texto. Cambiar de vista conserva la fuente. Al editar visualmente, el editor puede normalizar la sintaxis y el formato de origen. Si un archivo importado es demasiado complejo para el editor visual, puedes simplificarlo en origen y volver a importarlo.

## Reunir copias dispersas

Antes de publicar, contrasta la aprobación, fecha de vigencia y contenido de cada copia con el cargo que corresponda. Una fecha de modificación reciente por sí sola no acredita la aprobación.

- Guarda el original que necesites conservar con **Adjuntar archivo**. Puedes adjuntar DOCX, PDF, TXT, CSV, XLSX, JPG o PNG de hasta 10 MB. Cada versión contiene un original o un texto editable.
- Para consultar un DOCX o un PDF, [genera una transcripción](#transcribir-un-word-o-pdf). Si necesitas redactar otra edición, abre **Nueva versión** en la misma ficha e importa el Markdown revisado. Usa **Consultar original** para cotejar las diferencias. Para conservar tablas como celdas puedes pegar un rango tabulado.
- Registra en la nota qué original contrastaste y qué diferencias resolviste. Si dos copias difieren, acuerda el contenido con el responsable antes de enviarlo a revisión.
- El sistema rechaza otra ficha con título equivalente, tipo y empresa de registro iguales. Revisa manualmente los originales con nombres distintos. Si tienes un Word y un PDF firmado, comprueba que coincidan y conserva la copia firmada. La aplicación todavía no empareja dos originales dentro de una misma versión ni verifica firmas externas.

Si otra persona guardó una versión mientras trabajabas, Tayka GRC rechaza la edición desactualizada, incluso al adjuntar un archivo. Conserva tu texto antes de cerrar, abre la última versión y vuelve a integrar los cambios que correspondan.

## Transcribir un Word o PDF

1. En **Biblioteca → Documentos**, elige **Ver versión**. Para un adjunto histórico busca la edición en **Historial y vínculos**. Comprueba el título y el número de versión.
2. Con permiso de gestión y descarga, pulsa **Generar transcripción**. Tayka GRC extrae el texto localmente bajo demanda. El adjunto queda intacto. Esta operación deja la aprobación, la publicación y las confirmaciones de lectura tal como estaban.
3. En **Ver transcripción**, coteja nombres, cifras, tablas y páginas con **Descargar original**. **Descargar Markdown** entrega el texto de la revisión que estás consultando.
4. En la última revisión, **Corregir texto → Guardar corrección** añade una revisión con autor y fecha. **Historial de transcripción** permite volver a las anteriores. Si otra persona se adelantó, conserva tus cambios y vuelve a abrir la ficha antes de integrarlos.

La transcripción pertenece a una sola versión. Las personas que pueden leerla en **Mis lecturas** también pueden consultar la transcripción disponible. Se comprueban los permisos de la versión y la integridad de la fuente al servir el texto y las descargas. Al retirar el acceso se bloquean las consultas posteriores. Las solicitudes de evidencia quedan fuera de este flujo de Biblioteca.

| Original | Qué conviene revisar |
| --- | --- |
| Word DOCX | Se recuperan títulos, texto, listas y tablas sencillas. Los enlaces conservan el texto visible y las imágenes pueden aportar su leyenda. Comprueba encabezados, notas, numeración y celdas combinadas. Para Word antiguo (.doc), prepara un DOCX antes de adjuntarlo. |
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

## Elegir quién lee y quién debe confirmar

Para compartir una política o un anexo con el grupo, selecciona **Acceso al publicar → Toda la organización**. Se incluye a las cuentas internas habilitadas con contratación o asignación vigente en cualquiera de las sociedades. Los auditores externos y las cuentas de arranque quedan excluidos de esta vía.

El acceso restringido es la opción inicial. Comprueba el valor al preparar una versión nueva porque el formulario parte de la distribución anterior. Los permisos individuales se gestionan por documento y se revisan en **Accesos individuales al documento**. Los procedimientos conservan el acceso por permisos.

La confirmación se configura por versión. Puedes delimitarla por empresa, área o cargo y establecer un plazo. Por ejemplo, toda la organización puede consultar una política y solo un área debe confirmar la lectura. Para dejar constancia, abre **Mis lecturas** y pulsa **Confirmar mi lectura**. Los gestores consultan pendientes y confirmaciones desde la versión.

## Leer sin descargar

En **Biblioteca → Documentos**, pulsa **Leer versión** junto al título. El número identifica la edición que se abrirá. Si hay una publicación vigente y un borrador más reciente, ese botón abre la vigente. Para consultar el borrador, elige **Ver versión** en **Ficha de la última versión**. En la ficha, **Historial y vínculos** permite abrir ediciones anteriores.

En **Mis lecturas**, selecciona **Leer documento**. La confirmación de lectura es una acción aparte. Desde un control, un contrato o una respuesta de debida diligencia, el icono de libro abre la versión exacta vinculada. Al preparar una nueva versión, **Consultar original** permite volver al borrador con los cambios intactos.

Tayka GRC presenta los documentos Markdown con formato y tablas. También muestra los documentos de texto plano UTF-8 de hasta 256 KiB tal como se guardaron. Para Word DOCX y PDF con transcripción disponible, abre **Ver transcripción**. Los originales se pueden descargar con los permisos correspondientes.

## Descargar una copia

Para una versión redactada en Markdown, abre **Exportar Word**, **Exportar PDF** o **Descargar Markdown**. En **Mis lecturas**, pulsa primero **Leer documento**. Para obtener las dos representaciones juntas, marca **Incluir el Markdown original en un ZIP** antes de elegir Word o PDF. Recibirás la fuente exacta y el ejemplar emitido en ese formato. La tabla en Word es editable.

La primera emisión conserva el ejemplar cifrado, su huella, la huella de la fuente, el formato, el autor de la emisión, la fecha, el estado, la etiqueta y la vigencia. Mientras coincidan estas condiciones de la versión, la descarga individual y la del ZIP entregan el mismo ejemplar. Si cambia el estado o la vigencia, se conserva el anterior y se emite el correspondiente al estado actual. El límite por ejemplar es de 10 MiB. Cada entrega comprueba los permisos y la integridad de ambos archivos.

Las copias muestran los rótulos de enlaces e imágenes sin cargar recursos externos. El código Mermaid se conserva como texto. La representación de diagramas queda pendiente. Si el documento excede los límites de composición, descarga el Markdown o simplifica el contenido. Las exportaciones admiten hasta 12 columnas y 1000 celdas en total. Desde siete columnas se usa orientación horizontal. Una celda que supera el alto útil de una página puede impedir la exportación a PDF.

Una copia descargada refleja el estado al momento de la descarga. Para consultar la versión actual, vuelve a la biblioteca.

## Verificación local

Consulta la [especificación del editor](../openspec/changes/gestion-documental-markdown/specs/documentos-evidencias/spec.md), los [criterios de transcripción y emisión](../openspec/changes/incorporacion-y-consulta-del-sgsi/specs/representaciones-documentales/spec.md), los [recorridos en escritorio](auditoria/flujos-escritorio.md) y las [comprobaciones de acceso e integridad](auditoria/seguridad.md#biblioteca-documental).
