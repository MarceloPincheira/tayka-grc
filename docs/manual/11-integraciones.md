# 11 · Excel, incorporación y asistentes

Puedes completar las cargas con tu sesión web sin conectar un asistente. Para conocer la diferencia entre preparar una propuesta y confirmar un cambio, revisa esta tabla.

| Tarea | Dónde empezar | Cuándo cambian los registros |
| --- | --- | --- |
| Descargar datos | Excel → Exportar | Se conservan intactos |
| Actualizar acciones | Excel → Importar acciones | Al aplicar los grupos seleccionados |
| Registrar pruebas CIS | Excel → Importar CIS | Al validar e importar el libro completo |
| Conciliar fuentes | Incorporar SGSI | Al confirmar las filas de la simulación |

## Descargar un Excel y comprobar su contenido

Necesitas permisos de consulta sobre **Intercambio Excel** y el módulo de origen para la empresa seleccionada. Un permiso individual sobre una ficha es insuficiente.

1. Abre **Excel** y confirma **Empresa** antes de elegir la operación. Cambiar de empresa borra la selección de archivos.
2. En **Exportar**, elige **Módulo**. Para Acciones, selecciona **Predeterminado** o una plantilla de la empresa en **Formato de columnas**.
3. Comprueba empresa, columnas y orden. Pulsa **Descargar Excel** y verifica el libro.

![Exportación de acciones con empresa, plantilla y orden de las columnas del archivo](imagenes/intercambio.png)

*Compara los encabezados de la derecha con el formato que espera quien recibirá el archivo.*

Consulta las [14 salidas, sus permisos y columnas](../intercambio.md). Revisa el texto libre antes de compartirlo. Si el enlace caduca tras diez minutos, genera otro.

## Preparar una plantilla e importar acciones

Necesitas administrar **Intercambio Excel** y **Acciones** en la empresa. Para acciones y pruebas CIS usa un archivo `.xlsx` de hasta 2048 KiB, con una sola hoja, encabezados y entre 1 y 1000 filas de datos. Sustituye fórmulas por valores y evita macros.

1. En **Excel → Importar acciones**, elige una plantilla o pulsa **Nueva plantilla**. Dale un nombre único en la empresa. En **Personalizar columnas** puedes cambiar encabezados y moverlos con las flechas. Pulsa **Guardar plantilla**.
2. Pulsa **Descargar plantilla vacía**. Mantén el orden y los títulos. Completa la descripción, el nombre exacto del cargo responsable y el plazo en formato `AAAA-MM-DD`. Usa **Consultar cargos** para comprobar nombres y vacantes. Para actualizar acciones existentes, conserva el identificador corporativo exportado.
3. Selecciona el archivo y pulsa **Revisar archivo**. Compara los valores anteriores y propuestos. Las filas del mismo identificador corporativo forman un grupo. Unifica descripción, cargo, plazo y avance si difieren dentro del grupo.
4. Ante coincidencias por descripción o código local, verifica la acción sugerida o elige **Mantener como acción distinta**. Para corregir, marca filas, elige campo y valor y pulsa **Corregir y revalidar**.
5. Marca filas o usa **Seleccionar válidas**. Revisa los grupos incluidos y campos que se actualizarán. Comprueba el recuento y pulsa **Aplicar**. Verifica el estado **Procesada** y abre el enlace a la acción.

Si hay errores, pulsa **Descargar rechazos**, revisa el motivo de cada fila y vuelve a cargar las correcciones con la misma plantilla. Para llevar una acción correctiva al 100 %, solicita la verificación independiente en su seguimiento. Intentar completarla por Excel puede bloquear toda la selección.

## Revertir una carga de acciones

1. En **Excel → Historial → Mis cargas de acciones**, busca por número o plantilla y abre la carga.
2. Pulsa **Revertir carga**, explica el motivo y pulsa **Confirmar reversión**.
3. Comprueba **Reversión registrada**. Cada acción queda **Revertida** o **Protegida**. Revisa las protegidas por cambios posteriores, dependencias o permisos. La carga queda cerrada.

![Tras confirmar una reversión desde el historial, comprueba qué acciones se revirtieron y cuáles quedaron protegidas por cambios posteriores, dependencias o permisos.](diagramas/reversion-excel.svg)

*Si alguien actualizó una acción después de aplicar la carga, comprueba que figure como **Protegida**.*

## Importar resultados de CIS Benchmarks

Necesitas permisos de administración de controles para toda la organización. En la empresa, necesitas gestionar el intercambio y consultar el inventario.

1. En **Excel → Importar CIS**, pulsa **Descargar plantilla de pruebas**.
2. Completa identificador del activo, tecnología, perfil, versión, fecha de prueba, fuente y resultado. Usa una fecha igual o anterior a hoy. Comprueba en **Ver valores admitidos** las opciones `pass`, `fail`, `exception` y `untested`.
3. Selecciona el libro y pulsa **Validar e importar**. Una fila inválida bloquea el libro completo. Corrígela y reintenta. Comprueba las pruebas en **Cumplimiento → Controles → Marcos y alcances → CIS Benchmarks**. CIS carece de reversión desde Excel.

## Crear un lote privado y cotejar los originales

Necesitas administrar el intercambio en la empresa. Solo podrás reabrir tus propios lotes mientras conserves el permiso.

![Incorporación del SGSI con selección de empresa, archivos, ZIP o carpeta y acceso a Mis lotes](imagenes/incorporacion.png)

*Elige la sociedad a la que pertenecen las fuentes antes de crear el lote.*

1. Abre **Incorporar SGSI** y selecciona **Empresa del lote**. Usa **Archivos o ZIP** o **Carpeta con subcarpetas**. Admite hasta 20 archivos por envío, 10 MB por archivo y 12 MB para la solicitud completa. Evita los ZIP anidados.
2. Pulsa **Crear lote**. En **Inventario de fuentes**, pulsa **Actualizar lote** mientras haya archivos en cola. Para retomar la revisión, abre **Mis lotes**.
3. Abre **Consultar fuente → Descargar original**. Coteja el texto, especialmente si aparece **OCR local** o **Extracción parcial**. Usa **Cotejar fechas, revisiones y responsables** cuando esté disponible.
4. Si una revisión tiene fechas contradictorias, selecciona **Fecha cotejada**, justifica tu elección y pulsa **Registrar sin publicar**. Los originales permanecen privados.

## Conciliar una tabla, aplicar filas y revisar la reversión

1. Abre una fuente XLSX. En **Plantilla de la empresa**, elige una guardada o **Configurar rangos**. Indica hoja, rango, fila de encabezados y destino. Admite hasta 12 rangos por configuración y 500 filas por lote.
2. En **Asignación por columna**, para procesos con el nombre en A y el número de cargo en C, escribe `A=name, C=owner_position_id`. Puedes guardar la configuración con un nombre. Pulsa **Simular carga**.
3. En **Simulación y procedencia**, activa **Por completar**. Compara cada propuesta con el valor anterior, hoja y celda. Corrige las fórmulas en el libro original y vuelve a cargarlo.
4. Para resolver una coincidencia, pulsa **Corregir o vincular**. Usa **ID de destino** solo tras verificar la ficha existente. El **Código corporativo** permite reconocer el registro en cargas futuras. Indica el valor y el motivo. Si necesitas respaldo, añade fuente, página y fragmento exacto. Pulsa **Volver a validar**.
5. Desmarca **Por completar**, selecciona las altas y modificaciones revisadas y pulsa **Confirmar selección**. Comprueba si cada fila figura como **Aplicada** u **Omitida** y consulta el destino. Incorporar un control deja pendientes su aplicabilidad y verificación.
6. Para deshacer cambios, activa **Revisar reversión**, selecciona filas y pulsa **Confirmar reversión**. Si aparece **Reversión en conflicto**, revisa cambios y vínculos posteriores. Puede ser necesario revertir primero las filas dependientes del mismo lote.

## Autorizar una aplicación local y compartir un fragmento

El proveedor del modelo puede procesar los datos compartidos. Revisa el destino y las condiciones de uso antes de autorizar. Necesitas verificación en dos pasos.

![Instalación del conector local con selector de aplicación e instrucciones de autorización](imagenes/asistencia-local.png)

*La dirección de la captura es de prueba. Usa la dirección que muestra tu instalación.*

1. El oficial abre **Asistencia local → Administrar permisos locales**, elige cuenta y aplicación, limita las operaciones y clasificaciones y pulsa **Guardar permisos**.
2. En **Instalar el conector**, elige tu aplicación de escritorio o terminal y sigue la [guía de asistencia local](../asistencia-local.md). Inicia una sola conexión. Comprueba servidor y aplicación en el navegador, marca lo necesario y pulsa **Autorizar selección**.
3. Mantén abierta la aplicación. En **Mis conexiones**, pulsa **Actualizar estado** hasta ver **Activa**. Si pasan cinco minutos sin completarse, reinicia la conexión. El acceso dura 30 días.
4. Para entregar texto, abre **Compartir un fragmento**, elige destino, tipo de fuente e identificador y pulsa **Revisar fragmento**. Copia hasta 4000 caracteres exactos, marca la autorización y pulsa **Autorizar envío**. Comunica el número de envío al asistente. Puede recogerlo una vez en 15 minutos. Mientras esté pendiente puedes usar **Cancelar envío**.
5. Revisa las **Propuestas de procesos** contra sus fuentes. Puedes corregir o descartar. **Confirmar y aplicar al proceso** requiere permiso de escritura y gestión del inventario.

## Consultar desde ChatGPT o Claude y revocar conexiones

La función 29 requiere que tu organización habilite el [conector remoto de solo lectura](../conector-mcp.md), tu cuenta y las categorías autorizadas.

1. Conecta desde el asistente. Comprueba el dominio de Tayka GRC, accede con segundo factor y revisa proveedor, destino y campos. Pulsa **Cancelar** o **Autorizar conexión**. Nunca pegues credenciales ni códigos en el chat.
2. Prueba «Resume las solicitudes de evidencia que vencen esta semana y recorre todas las páginas». Cada consulta respeta tus permisos vigentes. Puedes consultar controles, madurez, riesgos y metadatos de documentos y evidencias según autorización. El conector remoto carece de acceso a adjuntos y de funciones de aprobación o edición.
3. En **Mi perfil → Conexiones**, pulsa **Actualizar conexiones**. En **Conexiones remotas**, revisa la última consulta y selecciona **Revocar acceso → Confirmar revocación**. Para una instalación local, entra en **Gestionar o revocar conexiones locales → Revocar → Confirmar revocación**.
4. Actualiza la lista y comprueba que la conexión desapareció y las nuevas consultas quedan bloqueadas. La revocación conserva las demás conexiones y el proveedor puede retener información ya recibida.

## Comprobar permisos de integración

Antes de importar o exportar, comprueba en **Mis accesos** la operación de intercambio y las facultades sobre el módulo, la empresa y los registros. Revisa el lote con la misma cuenta que lo creó. Validar un lote, aplicarlo, revertirlo y descargar el resultado son operaciones distintas. Si el OSI retira el permiso, comprueba también las tareas pendientes. Para la asistencia local revisa el consentimiento y las fuentes habilitadas antes de conectar el cliente. La conexión conserva los límites de la cuenta.

---

[← Capacitación, cambios y privacidad](10-operaciones.md) · [Índice del manual](README.md)
