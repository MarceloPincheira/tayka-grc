## Purpose

Incorporar fuentes previas al SGSI mediante lotes revisables, con trazabilidad desde cada valor hasta su origen y protección de los cambios posteriores.

## ADDED Requirements

### Requirement: 3.1 Recepción protegida de carpetas y ZIP
Tayka GRC SHALL recibir carpetas y archivos ZIP en un lote de acceso restringido que conserve los originales y la estructura relativa, sin publicar archivos ni modificar los registros del SGSI al recibirlos.

#### Scenario: Carpetas con archivos homónimos
- **WHEN** una persona autorizada carga dos archivos de igual nombre en subcarpetas diferentes
- **THEN** se conservan ambos con su ruta relativa y se pueden distinguir en el lote de la empresa elegida.

#### Scenario: Contenedor inseguro
- **WHEN** una entrada contiene rutas absolutas, intenta salir de la carpeta, usa enlaces para acceder a otros archivos o supera los límites de expansión
- **THEN** se rechaza la carga sin escribir fuera del lote, ejecutar contenido ni dejar archivos disponibles para importar.

### Requirement: 3.2 Inventario de fuentes
Tayka GRC SHALL inventariar la ruta, el formato detectado, el código y la versión disponibles de cada archivo, distinguir duplicados de versiones diferentes e identificar fuentes no procesables.

#### Scenario: Contenido repetido bajo otro nombre
- **WHEN** dos archivos idénticos tienen nombres diferentes y un tercero contiene otra versión del mismo código
- **THEN** se señalan las dos copias y la versión distinta conservando las tres procedencias.

#### Scenario: Identificación incompleta
- **WHEN** el formato es incompatible o no se puede determinar el código o la versión
- **THEN** el inventario indica la limitación y permite continuar con las demás fuentes sin inventar identificadores ni versiones.

### Requirement: 3.3 Importador universal de Excel
Tayka GRC SHALL permitir elegir hojas, rangos y filas de encabezados, asociar columnas a campos del módulo de destino y revisar las filas interpretadas antes de aplicar un libro Excel sin exigir una disposición fija.

#### Scenario: Libro con varias tablas
- **WHEN** se eligen dos rangos de hojas diferentes con encabezados en distintas filas
- **THEN** cada rango admite su propio mapeo y la vista previa conserva los números de fila originales y excluye las celdas ajenas a la selección.

#### Scenario: Asignación ambigua o contenido activo
- **WHEN** dos columnas se asignan de forma incompatible al mismo campo o una celda seleccionada contiene una fórmula
- **THEN** se identifica el conflicto y se impide aplicar los datos afectados sin ejecutar fórmulas, macros ni vínculos externos.

### Requirement: 3.4 Plantillas de importación por organización
Tayka GRC SHALL permitir guardar y reutilizar por organización la selección de hojas, rangos, encabezados, destino y mapeo de columnas respetando los permisos por empresa.

#### Scenario: Repetir una estructura
- **WHEN** se aplica una plantilla autorizada a otro libro compatible
- **THEN** se recupera la configuración y se muestra una vista previa con los datos del nuevo libro antes de confirmar.

#### Scenario: Estructura modificada
- **WHEN** falta una columna prevista en la plantilla
- **THEN** se exige revisar la asignación incompatible sin desplazar los datos a otras columnas.

#### Scenario: Plantilla ajena
- **WHEN** se solicita por identificador una plantilla de otra organización
- **THEN** se impide consultar o usar su configuración.

### Requirement: 3.5 Registros y relaciones del SGSI
Tayka GRC SHALL admitir la incorporación de activos, proveedores, clientes, riesgos, controles, obligaciones, procesos y responsables, con los permisos, validaciones y relaciones de cada módulo.

#### Scenario: Registros relacionados
- **WHEN** se confirman filas válidas de los ocho tipos, incluidas referencias a cargos y registros existentes
- **THEN** se crean o actualizan los registros seleccionados en su ámbito y se conservan las relaciones confirmadas sin duplicar las identidades compartidas.

#### Scenario: Responsable sin identificar o vínculo restringido
- **WHEN** el responsable no se puede asociar a un cargo válido o una relación requiere acceso a otra empresa sin permiso
- **THEN** queda pendiente la relación sin revelar registros restringidos, crear cuentas ni conceder privilegios.

### Requirement: 3.6 Reconocimiento de datos documentales
Tayka GRC SHALL identificar metadatos, tablas, fechas, revisiones y responsables en documentos legibles y presentar los valores extraídos para cotejo con su fuente.

#### Scenario: Tabla de revisiones
- **WHEN** un documento incluye una cabecera y una tabla con varias revisiones
- **THEN** se distinguen las fechas y responsables de cada revisión y se puede verificar de qué parte del documento proviene cada dato.

#### Scenario: Fechas incompatibles
- **WHEN** la cabecera y la tabla difieren sobre la fecha de una misma revisión
- **THEN** se muestran ambos valores para resolver la discrepancia sin asignar vigencia ni publicar una versión.

### Requirement: 3.7 OCR local
Tayka GRC SHALL permitir el reconocimiento óptico de caracteres (OCR) dentro de la instalación para imágenes y páginas escaneadas, conservando el original y distinguiendo el texto reconocido del texto nativo.

#### Scenario: Documento mixto
- **WHEN** se procesa un documento con una página de texto y otra escaneada
- **THEN** se puede cotejar el texto de cada página con su original sin duplicar texto nativo ni enviar el documento a servicios externos.

#### Scenario: Página ilegible
- **WHEN** una página no se puede reconocer
- **THEN** se marca la extracción como parcial y se indica la página que requiere revisión manual sin completar el texto por conjetura.

### Requirement: 3.8 Interpretación opcional por MCP
Tayka GRC SHALL permitir solicitar por MCP sugerencias de interpretación sobre contenido autorizado, sujetas a revisión humana y a los permisos y consentimientos de cada envío. La incorporación completa seguirá disponible sin IA.

#### Scenario: Interpretación con referencias
- **WHEN** el titular revisa y autoriza compartir un fragmento con el asistente habilitado
- **THEN** las sugerencias quedan separadas de los datos verificados, vinculadas a su fuente y disponibles para corregirlas o descartarlas.

#### Scenario: Asistente deshabilitado o envío rechazado
- **WHEN** no hay conexión permitida o el titular rechaza el envío
- **THEN** no se comparte contenido y se puede continuar con el mapeo, la revisión y la incorporación manuales.

#### Scenario: Afirmación de cumplimiento
- **WHEN** el asistente interpreta que una política acredita un control
- **THEN** la sugerencia no acredita cumplimiento ni aprueba evidencias y se conservan los estados de implementación y verificación del control.

### Requirement: 3.9 Conciliación de coincidencias
Tayka GRC SHALL comparar los datos del lote entre sí y con los registros autorizados, mostrar duplicados, diferencias y vínculos y permitir resolver coincidencias antes de aplicar cambios.

#### Scenario: Identidad compartida
- **WHEN** varias filas identifican el mismo registro corporativo con valores distintos y relaciones complementarias
- **THEN** se muestran las diferencias por campo y se pueden conservar todos los vínculos válidos al confirmar una única identidad.

#### Scenario: Coincidencia débil
- **WHEN** solo coinciden una descripción o un código local
- **THEN** se solicita decidir si se vinculan o se mantienen separados y se impide la fusión automática.

### Requirement: 3.10 Simulación y confirmación del lote
Tayka GRC SHALL simular las altas, cambios y omisiones antes de aplicar un lote, con totales, diferencias por campo y motivos. Solo se aplicará la selección válida confirmada por una persona autorizada tras revalidar la simulación.

#### Scenario: Aplicación parcial
- **WHEN** se simula un lote con altas, modificaciones y filas omitidas
- **THEN** se muestran los valores anteriores y propuestos sin modificar el SGSI y se pueden confirmar solo las filas válidas elegidas y corregir las demás.

#### Scenario: Simulación desactualizada
- **WHEN** cambian la fuente, el mapeo, los registros de destino o los permisos antes de ejecutar la selección
- **THEN** se impide aplicar la selección desactualizada y se exige una nueva revisión con los permisos vigentes.

### Requirement: 3.11 Datos por completar
Tayka GRC SHALL reunir en «Por completar» los datos faltantes, las contradicciones y los supuestos, con su origen y el motivo de revisión. Los valores desconocidos permanecerán sin informar hasta su resolución.

#### Scenario: Resolver una discrepancia
- **WHEN** la persona revisa dos valores contradictorios, justifica el valor elegido y vuelve a validar
- **THEN** se registra quién resolvió la diferencia, se conservan las fuentes y se actualiza la simulación.

#### Scenario: Campo obligatorio sin respaldo
- **WHEN** falta un valor obligatorio o solo existe una suposición
- **THEN** el registro queda pendiente sin asignar ceros, fechas, responsables ni estados ficticios.

### Requirement: 3.12 Procedencia de cada dato
Tayka GRC SHALL conservar por valor incorporado el lote, archivo, versión de origen y localización aplicable, incluida la hoja, fila y columna o la página y fragmento. Las correcciones humanas conservarán el vínculo con la fuente.

#### Scenario: Cotejar un registro de fuentes múltiples
- **WHEN** una persona autorizada revisa un registro formado con una hoja de cálculo y un documento
- **THEN** puede localizar la celda y el fragmento que respaldaron cada campo en las versiones importadas, aunque existan versiones más recientes.

#### Scenario: Acceso retirado al original
- **WHEN** se consulta la procedencia o se intenta descargar la fuente después de perder el permiso de lectura
- **THEN** se conserva la relación histórica sin entregar metadatos restringidos, fragmentos ni archivos.

### Requirement: 3.13 Cargas incrementales idempotentes
Tayka GRC SHALL reconocer los registros, cambios y vínculos ya aplicados en cada ámbito y procesar únicamente las novedades confirmadas sin eliminar registros ausentes de una carga posterior.

#### Scenario: Nueva entrega parcial
- **WHEN** se carga una nueva versión con una fila modificada, una nueva y otras ausentes
- **THEN** se proponen solo el cambio y el alta y se conservan los registros omitidos y sus relaciones.

#### Scenario: Reintento de una carga
- **WHEN** se vuelve a enviar el mismo contenido o se reanuda un trabajo interrumpido después de aplicar algunas filas
- **THEN** se identifican las filas procesadas y no se duplican registros, versiones, vínculos ni avisos.

### Requirement: 3.14 Reversión protegida
Tayka GRC SHALL permitir a una persona autorizada revisar y revertir los efectos de un lote sin perder ediciones, vínculos ni decisiones posteriores. La bitácora conservará el lote, el actor, la fecha, los efectos revertidos y los conflictos.

#### Scenario: Reversión sin cambios posteriores
- **WHEN** se confirma la reversión de altas, modificaciones y relaciones intactas
- **THEN** se restablece el estado anterior en el ámbito autorizado y se conserva el historial de incorporación y reversión.

#### Scenario: Edición o dependencia posterior
- **WHEN** un registro fue editado, recibió nuevos vínculos o sustenta una decisión posterior a la carga
- **THEN** se protege el registro afectado, se informa el conflicto y se permite revertir por separado los efectos independientes que sigan autorizados.
