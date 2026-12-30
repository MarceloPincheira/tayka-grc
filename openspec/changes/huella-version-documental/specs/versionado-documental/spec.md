# Spec Delta

## ADDED Requirements

### Requirement: Hash del contenido de una versión

Tayka GRC SHALL identificar el contenido mediante el SHA-256 de los bytes exactos de la fuente confirmada por el servidor. Se conserva SHA-256, de la familia SHA-2 aprobada por el [NIST](https://csrc.nist.gov/projects/hash-functions). Se descarta MD5 porque este uso exige resistencia a colisiones, según la [RFC 6151, sección 2](https://www.rfc-editor.org/rfc/rfc6151.html#section-2).

#### Scenario: Subir o importar un documento
- **WHEN** se guarda una versión desde un archivo, aunque carezca de vista previa
- **THEN** el «Hash del contenido» coincide con el SHA-256 del original descargado sin transformaciones, incluidos sus metadatos internos
- **AND** se excluyen el nombre externo, el cifrado del almacén y las decisiones registradas por Tayka GRC. Una transcripción, el texto extraído y los adjuntos conservan su identidad separada.

#### Scenario: Guardar una versión en Tayka GRC
- **WHEN** se guarda el cuerpo redactado en Markdown o mediante el editor visual
- **THEN** el «Hash del contenido» corresponde al Markdown original descargable de la versión, anterior a aplicar la presentación de la hoja
- **AND** dos versiones con la misma fuente mantienen la misma huella aunque cambie el logo, la cabecera o el pie. Conservan sus números, autores y decisiones independientes.

#### Scenario: Distinguir integridad y aprobación
- **WHEN** se aprueba, publica o sustituye una versión
- **THEN** se conserva su hash de contenido. La comprobación de bytes se distingue de la decisión de aprobación y de la validación de una firma digital.

### Requirement: Hash del archivo emitido

Tayka GRC SHALL identificar cada ejemplar por el SHA-256 de sus bytes finales, después de aplicar el formato y la presentación, tanto si la fuente se subió como si se redactó en Tayka GRC.

#### Scenario: Original sin emisiones
- **WHEN** se consulta una versión que aún no tiene ejemplares
- **THEN** se muestra el hash del contenido y «Sin archivos emitidos». Una descarga directa del original, una vista previa o un adjunto adicional no crean una emisión.
- **AND** un Word o PDF subido conserva su huella de original al transcribirlo. Si se guarda la transcripción como una nueva versión Markdown, sus exportaciones se registran bajo esa nueva versión.

#### Scenario: Emitir y volver a consultar
- **WHEN** se exporta un Word o PDF o se recupera un ejemplar existente
- **THEN** el «Hash del archivo emitido» coincide con el SHA-256 de ese archivo descargado y se identifica por versión, formato y fecha de emisión
- **AND** se distinguen las emisiones del mismo formato. Al incluir la fuente en ZIP, la huella corresponde al Word o PDF interior y se identifica como tal.

#### Scenario: Descargar Markdown transformado
- **WHEN** se descarga Markdown con logo o plantilla
- **THEN** se muestra la huella de los bytes entregados, identificada como descarga de la sesión y separada del original y del historial de emisiones conservadas.

#### Scenario: Exportar la tabla sin exponer otras versiones
- **WHEN** se crea una nueva copia con plantilla Word, PDF o Markdown
- **THEN** el control de versiones identifica el hash de contenido de la versión exportada. Las huellas históricas se consultan en la aplicación con autorización individual para evitar incluirlas en copias que se reutilizan entre lectores.
- **AND** el hash del archivo final se ofrece en la interfaz fuera del propio archivo. Los originales y ejemplares previos permanecen intactos.

### Requirement: Consulta legible y privada de huellas

Tayka GRC SHALL ofrecer las huellas SHA-256 en la ficha de Biblioteca, la lectura y la revisión documental con etiquetas y acciones de copia independientes. El listado general se mantiene libre de huellas.

#### Scenario: Identificar y copiar
- **WHEN** se consultan las huellas de una versión
- **THEN** se distinguen la fuente y los ejemplares por formato y procedencia. Se pueden leer y copiar los 64 caracteres hexadecimales en minúsculas sin prefijos, espacios ni saltos de línea
- **AND** se confirma la copia y, si el navegador la impide, se permite seleccionar el valor. Se mantiene el acceso por teclado y la lectura a 360 píxeles en ambos temas sin desbordamiento.

#### Scenario: Consultar el control de versiones
- **WHEN** se presenta la tabla de la plantilla en pantalla
- **THEN** conserva las cinco columnas y muestra la huella de contenido en una línea de ancho completo junto a cada versión autorizada
- **AND** una plantilla de ejemplo o una edición sin confirmar indica «Pendiente de confirmar» sin heredar la huella anterior.

#### Scenario: Cambiar de versión o de permisos
- **WHEN** cambia la versión seleccionada o se pierde el permiso de descarga
- **THEN** el servidor verifica los permisos por versión y omite las huellas restringidas y sus emisiones. La interfaz descarta las respuestas de una versión anterior y distingue un error de consulta de una lista vacía.

#### Scenario: Discrepancia de integridad
- **WHEN** al recuperar el contenido o una emisión los bytes difieren de su referencia
- **THEN** se bloquea la entrega afectada y las nuevas emisiones dependientes, se informa del fallo y se registra sin sobrescribir la huella de referencia.
