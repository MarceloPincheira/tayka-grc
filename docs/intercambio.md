# Intercambio Excel

En **Excel** (`/intercambio`), confirma la empresa antes de elegir una operación. Solo se muestran las operaciones autorizadas. Al cambiar de empresa se descartan las selecciones de archivo.

| Operación | Pasos |
| --- | --- |
| **Exportar** | Elige un módulo. Comprueba la empresa, las columnas y el orden del archivo antes de pulsar **Descargar Excel**. En Acciones puedes usar el formato predeterminado o una plantilla de la empresa. |
| **Importar acciones** | Elige o crea una plantilla. Carga el archivo y pulsa **Revisar archivo**. Las acciones cambian cuando aplicas las filas seleccionadas. |
| **Importar CIS** | Descarga la plantilla fija. **Validar e importar** guarda los resultados de todas las filas si pasan la validación. |
| **Historial** | Abre una de tus cargas de acciones para retomar la revisión, consultar el resultado o solicitar una reversión. |

## Permisos y contenido de las 14 salidas

Se requiere consulta de **Intercambio Excel** (`exchange`) y del módulo de origen para toda la empresa seleccionada o para el grupo. Un permiso sobre un registro individual queda limitado a ese registro y resulta insuficiente para exportar la matriz de una empresa. La empresa contratante y el filtro de la pantalla carecen de efecto sobre la autorización. La administración de un recurso incluye su consulta.

| Salida | Permiso adicional | Columnas y límites |
| --- | --- | --- |
| Acciones | Acciones | Las nueve columnas configurables descritas abajo. Cada origen se verifica por separado. |
| CIS Benchmarks | Administración corporativa de controles y consulta del inventario de la empresa | Las siete columnas del formato CIS. Se valida que el activo pertenezca a la empresa. |
| Riesgos | Riesgos | ID, nombre, cargo propietario, amenaza y vulnerabilidad. Se omiten simulaciones, documentos y activos relacionados. |
| Auditorías | Auditorías | ID, nombre, inicio y término. Se omiten lectores, hallazgos, actas y documentos. La lectura temporal de un expediente de certificación no habilita la exportación. |
| Matriz legal | Controles | Norma, artículo, obligación, responsable, estado, vigencia y código del control. Solo decisiones visibles en la matriz de cobertura de hoy. |
| Solicitudes de evidencia | Evidencias | ID, título, responsable, estado, período, plazo original y plazo vigente. Se omiten archivos, notas e historial de revisión. |
| Documentos vigentes | Documentos | Título, tipo, versión, publicación y vigencia. Se comprueba el permiso de descarga de cada versión publicada, confirmada, vigente e íntegra. Se omiten archivos, rutas privadas y huellas. |
| Contratos de proveedores | Inventario | ID del contrato, proveedor, servicio, criticidad, responsable, fechas y evaluación. Se omiten las referencias a evidencias. |
| Integraciones de clientes | Inventario | ID de la integración, cliente, servicio, API, entorno, datos, operaciones y permisos expuestos. |
| Incidentes | Incidentes | ID, nombre, gravedad, estado, momento en UTC y medidas. Se omiten contactos históricos, riesgos asociados y evidencias. |
| Activos | Inventario | ID, nombre, cargos de propietario y custodio, tipo, sensibilidad y criticidad. |
| Aplicabilidad | Controles | Código, control, servicio, marco, edición, aplicabilidad, justificación, revisión y cargo responsable de la última evaluación o de la decisión inicial. Solo decisiones visibles en la matriz de cobertura de hoy. |
| Servicios | Inventario | ID, nombre y responsable. |
| Procesos | Inventario | ID, nombre y responsable. |

Las columnas de responsable, propietario y custodio contienen el nombre del cargo registrado en **Organización**, por ejemplo `OSI`, `CFO` o `CTO`. El cargo se conserva cuando cambia su titular o queda vacante. Si un registro antiguo solo tiene una cuenta personal, la celda queda vacía hasta que se asigne un cargo de forma explícita.

Los libros excluyen las contraseñas, los factores de autenticación y las notas privadas del oficial. Los campos de texto libre que sí integran una salida se exportan tal como fueron registrados. Revisa su contenido antes de compartir una copia fuera del grupo.

Cada solicitud de exportación genera una dirección firmada para esa cuenta, empresa, módulo y plantilla. El enlace caduca en **10 minutos**. El servidor verifica de nuevo los permisos al descargar y antes de entregar el libro. Si el acceso vence o se revoca, la descarga se bloquea aunque la firma siga vigente. Los libros se generan bajo demanda. La descarga indica que se preparó una respuesta y no acredita la recepción por un tercero.

## Plantillas de acciones

Para una primera carga, sigue el [ejemplo de preparación e importación de acciones](manual/11-integraciones.md#preparar-una-plantilla-e-importar-acciones). Si ya se aplicó el archivo, revisa [cuándo puedes revertir la carga](manual/11-integraciones.md#revertir-una-carga-de-acciones).

Usa **Nueva plantilla** y asigna un nombre único dentro de la empresa. Puedes guardar las columnas sugeridas o abrir **Personalizar columnas** para editar los encabezados y ordenarlos con las flechas. Los encabezados deben ser distintos y tener hasta 100 caracteres. El nombre de plantilla también admite hasta 100 caracteres. El encabezado `Motivo del rechazo` está reservado. Guarda una plantilla nueva si cambia el formato y conserva la anterior para las cargas que la usan.

**Plantillas anteriores con cuentas.** Las plantillas con `owner_id` y sus cargas quedan archivadas en la base de datos. Desde Excel ya no se pueden abrir, aplicar ni revertir esas cargas. Crea una plantilla con un nombre nuevo y descarga la matriz actual para conservar los identificadores corporativos. Completa los cargos pendientes antes de importar. El sistema evita convertir automáticamente identificadores de cuentas en cargos.

| Campo interno | Obligatorio | Contenido |
| --- | --- | --- |
| `name` | Sí | Descripción de la acción, hasta 255 caracteres. |
| `owner_position` | Sí | Nombre exacto del cargo responsable, respetando mayúsculas y acentos. Abre **Consultar cargos** para ver los nombres admitidos y las vacantes de la empresa. |
| `due_on` | Sí | Plazo interno en formato `AAAA-MM-DD`. |
| `corporate_code` | Opcional | Identificador del grupo, hasta 100 caracteres. Conserva el código exportado en cada actualización. El formato `TAYKA-<ID>` identifica acciones existentes sin código importado. |
| `local_code` | Opcional | Código de la empresa, hasta 100 caracteres. Usa celdas de texto para conservar ceros iniciales. |
| `progress` | Opcional | Entero de 0 a 100. Una celda vacía conserva el avance actual o inicia en cero una acción nueva. |
| `origin_type` | Junto con `origin_id` | `risk` para riesgo, `incident` para incidente, `finding` para hallazgo y `topic` para acuerdo aprobado del comité. |
| `origin_id` | Junto con `origin_type` | ID entero positivo del origen. Debe estar autorizado. Se verifica la auditoría del hallazgo y el acceso del oficial al acuerdo. |
| `effect` | Opcional | Efecto en el riesgo, hasta 1000 caracteres. Solo se admite con un origen `risk`. |

**Descargar plantilla vacía** conserva los encabezados y el orden exactos. El libro exportado con datos puede incluir varias filas de una misma acción, por sus vínculos o códigos locales. Los vínculos con respuestas de debida diligencia se gestionan en su módulo. El libro de acciones admite los cuatro tipos de origen indicados en la tabla.

## Revisar, corregir y aplicar

Para guardar plantillas, cargar, corregir, aplicar o revertir acciones se requiere administración de Intercambio Excel y Acciones en la empresa. Cada persona retoma sus propias cargas desde **Historial → Mis cargas de acciones**.

1. Sube el archivo con **Revisar archivo**. La vista previa muestra los valores anteriores y propuestos. Las filas del mismo identificador corporativo se agrupan. Si difieren en descripción, responsable, plazo o avance, unifica esos campos.
2. Si solo coinciden el código local o la descripción, elige el registro sugerido o **Mantener como acción distinta**. Los vínculos autorizados se conservan al agrupar. Si se pierde el permiso sobre un origen, su tipo, identificador y efecto se ocultan en la vista previa y en los rechazos. Revisa el vínculo antes de volver a cargar la fila.
3. Selecciona una o varias filas, elige el campo, escribe el valor y pulsa **Corregir y revalidar**. Para cambiar la responsabilidad, selecciona un cargo del catálogo. La vista previa indica si está vacante en esa empresa. Cada corrección vuelve a calcular los grupos y errores.
4. Selecciona las filas válidas y marca los campos que deseas actualizar en acciones existentes. La selección de una fila incluye todo su grupo. Los códigos locales y vínculos válidos se agregan al aplicar el grupo. Las acciones nuevas usan todos los campos. Los registros ausentes permanecen intactos. Si cambian los datos de la vista previa, actualízala y revisa las diferencias.
5. **Descargar rechazos** entrega las filas pendientes con error y una última columna con el motivo. Corrige las filas y vuelve a subirlas con la misma plantilla. El motivo se ignora al leer el libro. El servidor reconoce los datos ya enviados por la misma cuenta y plantilla. Repetir una carga idéntica abre la existente y conserva las filas procesadas.
6. Para deshacer los cambios de una carga, pulsa **Revertir carga**, indica el motivo y confirma. Se restauran los valores y vínculos anteriores o se retiran las acciones creadas cuando es seguro. Las ediciones posteriores, nuevas dependencias y restricciones de acceso pueden impedir la reversión de una acción. El resultado identifica las acciones protegidas. La carga queda cerrada y se registra la operación en bitácora.

**Acciones correctivas.** Para llevar una corrección al 100 %, solicita la verificación independiente en el seguimiento de la acción. Si la carga intenta completarla, se cancela la selección completa. Desmarca el campo de avance para aplicar los demás cambios o corrige la fila y vuelve a intentarlo. Puedes reimportar un avance del 100 % si ya estaba registrado. Si una reversión completaría una corrección pendiente, la acción se conserva y aparece entre las protegidas.

## CIS Benchmarks

En **Controles → Marcos y alcances → CIS Benchmarks** puedes consultar, registrar e importar pruebas por activo.

La importación exige administración de Intercambio Excel en la empresa, administración corporativa de controles y consulta de su inventario. **Descargar plantilla de pruebas** entrega estas siete columnas en orden.

| Encabezado | Valor |
| --- | --- |
| `asset_id` | ID de un activo de la empresa. |
| `technology` | Tecnología evaluada. |
| `profile` | Perfil utilizado. |
| `version` | Versión del Benchmark. |
| `tested_on` | Fecha `AAAA-MM-DD` de hoy o anterior. |
| `source` | Fuente de la medición. |
| `result` | `pass`, `fail`, `exception` o `untested`. |

Todos los campos son obligatorios. Tecnología, perfil, versión y fuente admiten hasta 255 caracteres. **Validar e importar** valida el libro completo en una transacción. Si una fila falla, corrígela antes de repetir el envío. Los resultados idénticos ya cargados desde Intercambio Excel se reconocen por sus siete valores. La vista previa por grupos, la carga parcial y la reversión descritas arriba corresponden a las acciones.

## Límites operativos y verificación

- Carga un archivo `.xlsx` de hasta **2048 KiB** con una sola hoja, una fila de encabezados y **1 a 1000 filas** de datos. Se ignoran las filas vacías. Divide los libros mayores antes de cargarlos.
- El contenedor ZIP interno admite hasta 200 entradas y 12 000 000 de bytes descomprimidos. Evita componentes binarios, macros y fórmulas. Reemplaza las fórmulas por valores.
- Se recortan los espacios exteriores al importar. Cada celda admite hasta 2000 caracteres, además de los límites particulares descritos arriba. Se aceptan fechas numéricas de Excel para plazos y pruebas. Se recomienda `AAAA-MM-DD` para evitar ambigüedades.
- La exportación escribe las celdas como texto y evita ejecutar fórmulas. Su tamaño depende de la cantidad de registros y vínculos autorizados. La generación se realiza en memoria durante la solicitud. Queda pendiente medir capacidad y tiempos con la infraestructura y los volúmenes de producción.
- Las comprobaciones automatizadas están en [ExchangeTest.php](../tests/Feature/Exchange/ExchangeTest.php) y [exchange.spec.ts](../tests/browser/exchange.spec.ts). Incluyen control de permisos al descargar, aislamiento de empresa, omisión de orígenes restringidos, exportación por cargo, bloqueo de plantillas de cuentas, rechazo de fórmulas, agrupación, carga parcial y protección de ediciones posteriores. Consulta [ExchangePolicy.php](../app/Exchange/Policies/ExchangePolicy.php), [ExportQuery.php](../app/Exchange/Queries/ExportQuery.php) y [Workbook.php](../app/Exchange/Services/Workbook.php) para revisar los controles aplicados.
