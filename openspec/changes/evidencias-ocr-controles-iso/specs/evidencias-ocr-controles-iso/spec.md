## ADDED Requirements

### Requirement: Lectura local por versión
El sistema SHALL procesar de forma local los adjuntos confirmados y sanos de solicitudes de controles del Anexo A de ISO 27001, tanto de implementación como de ejecución.

#### Scenario: Carga y preparación histórica
- **WHEN** se confirma una nueva versión o se ordena preparar versiones anteriores por lotes
- **THEN** se procesa en segundo plano de manera idempotente, verificando autorización, empresa, control, período e integridad del original
- **AND** se excluyen archivos ajenos al alcance, incluso si están vinculados a procesos u otros marcos

#### Scenario: Archivos compatibles
- **WHEN** se presenta una imagen JPG o PNG, un PDF digital, escaneado o mixto, TXT, CSV, DOCX o XLSX
- **THEN** se conserva el texto extraído por unidad, usando OCR local para las imágenes y las páginas escaneadas, sin enviar el original a terceros
- **AND** el contenido queda cifrado, se limita el uso de recursos y un fallo no modifica ni elimina el original

#### Scenario: Control humano
- **WHEN** una persona autorizada revisa la lectura o solicita un nuevo procesamiento
- **THEN** puede consultar páginas y original, registrar la revisión y distinguir los intentos y errores sin perder la última extracción válida ni aprobar la evidencia

### Requirement: Búsqueda verificable
El sistema SHALL ofrecer resultados de evidencias por palabras y significado en sugerencias y resultados completos, con verificación de acceso al archivo en cada operación.

#### Scenario: Cita navegable
- **WHEN** una persona autorizada encuentra una coincidencia en un adjunto
- **THEN** identifica el archivo, versión, fragmento, página o unidad, control autorizado, período y estado y puede consultar el original en la página indicada cuando sea paginado

#### Scenario: Restricción y revocación
- **WHEN** la persona solo ve el control o solicitud, pertenece a otro alcance, pierde el permiso o la versión se daña
- **THEN** se omiten el archivo y su texto de la inferencia, sugerencias, filtros, recuentos, enlaces, historial y comparaciones de evidencias y se impide la apertura directa

### Requirement: Revalidación privada
La persona SHALL poder guardar, volver a ejecutar, comparar y eliminar sus consultas de evidencia.

#### Scenario: Cambios desde la referencia
- **WHEN** se repite una búsqueda guardada
- **THEN** se identifican coincidencias nuevas, modificadas y ausentes con respecto a la referencia original, con filtros y sin limitarse a la primera página
- **AND** se excluyen versiones ya inaccesibles de ambos conjuntos y recuentos, sin revelar su existencia ni permitir acceso a consultas de otro usuario

#### Scenario: Comparación incompleta
- **WHEN** no es posible completar la inferencia necesaria para guardar o comparar una consulta
- **THEN** se impide guardar o presentar cambios parciales y se conserva intacta la referencia anterior
- **AND** la búsqueda global por texto sigue disponible

#### Scenario: Coincidencia y confidencialidad de la cita
- **WHEN** solo coincide el título de la solicitud
- **THEN** se mantiene el acceso al resultado de la solicitud sin atribuir al texto del archivo una coincidencia de su título heredado
- **AND** una versión sin acceso de archivo y una inexistente son indistinguibles al solicitar revisión o reproceso

#### Scenario: Históricos extensos
- **WHEN** se consulta una colección de evidencias con muchas versiones
- **THEN** se descifra el contenido en lotes acotados y se conserva la referencia a la mejor unidad de cada versión
- **AND** la verificación de permisos para enlaces y recuentos usa los metadatos vigentes sin recuperar todo el texto de nuevo
