# Biblioteca documental del SGSI

En el menú **Biblioteca** se abre **Mis lecturas**, con los documentos vigentes que puedes consultar. Para redactar, revisar o publicar, abre **Documentos**. Estas opciones dependen de los permisos de tu cuenta.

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
- Abre **Nueva versión** en la misma ficha. Usa **Consultar original**, pega el texto, aplica el formato y revisa las tablas. Para conservarlas como celdas usa un rango tabulado. El pegado ordinario incorpora texto plano. También puedes importar un archivo Markdown ya preparado.
- Registra en la nota qué original contrastaste y qué diferencias resolviste. Si dos copias difieren, acuerda el contenido con el responsable antes de enviarlo a revisión.
- El sistema rechaza otra ficha con título equivalente, tipo y empresa de registro iguales. Los archivos con nombres distintos requieren revisión manual. La conversión de Word o PDF en texto editable, la fusión de copias y la verificación de aprobaciones externas se hacen de forma manual.

Si otra persona guardó una versión mientras trabajabas, Tayka GRC rechaza la edición desactualizada, incluso al adjuntar un archivo. Conserva tu texto antes de cerrar, abre la última versión y vuelve a integrar los cambios que correspondan.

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

Tayka GRC presenta los documentos Markdown con formato y tablas. También muestra los documentos de texto plano UTF-8 de hasta 256 KiB tal como se guardaron. Los demás adjuntos se pueden descargar con los permisos correspondientes.

## Descargar una copia

Abre la versión y elige **Exportar Word**, **Exportar PDF** o **Descargar Markdown**. En **Mis lecturas**, pulsa primero **Leer documento**. Word y PDF identifican el documento, versión, estado y período de vigencia. La tabla en Word es editable. Los adjuntos se descargan en su formato original.

Las copias muestran los rótulos de enlaces e imágenes sin cargar recursos externos. El código Mermaid se conserva como texto. La representación de diagramas queda pendiente. Si el documento excede los límites de composición, descarga el Markdown o simplifica el contenido. Las exportaciones admiten hasta 12 columnas y 1000 celdas en total. Desde siete columnas se usa orientación horizontal. Una celda que supera el alto útil de una página puede impedir la exportación a PDF.

Una copia descargada refleja el estado al momento de la descarga. Para consultar la versión actual, vuelve a la biblioteca.

## Verificación local

Consulta la [especificación](../openspec/changes/gestion-documental-markdown/specs/documentos-evidencias/spec.md), los [recorridos en escritorio](auditoria/flujos-escritorio.md) y las [comprobaciones de acceso e integridad](auditoria/seguridad.md#biblioteca-documental).
