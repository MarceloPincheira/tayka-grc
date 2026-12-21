## Purpose

Permitir al oficial mantener el logo corporativo que identifica las copias de la biblioteca, con independencia de la sociedad y sin alterar el original.

## ADDED Requirements

### Requirement: Configurar la presentación del grupo
Tayka GRC SHALL reservar al oficial de seguridad habilitado la carga, sustitución, configuración y retirada de un único logo por instalación.

#### Scenario: Configurar desde Organización
- **WHEN** el OSI abre Empresas y selecciona Configurar logo
- **THEN** puede elegir PNG o JPEG, cambiar la alineación entre izquierda, centro y derecha y fijar un ancho de referencia entero de 40 a 320 px
- **AND** la vista previa usa las proporciones de la imagen, admite transparencia y limita ambos lados a 320 px, con valores iniciales izquierda y 160 px
- **AND** si un JPEG incluye orientación EXIF, se respeta al guardar el logo para que la imagen descargada coincida con la vista previa
- **AND** al guardar y recargar se conserva el logo compartido, se puede ajustar sin subir otro archivo y cancelar descarta el borrador.

#### Scenario: Rechazar cargas y cambios indebidos
- **WHEN** falta la imagen inicial, el archivo es inválido, supera 2 MiB o 4096 px por lado, la configuración es inválida o la revisión ha cambiado
- **THEN** el servidor rechaza la operación sin alterar el logo anterior y la interfaz comunica el problema.
- **WHEN** una cuenta sin rol de oficial solicita directamente la imagen de configuración o intenta modificarla
- **THEN** la operación queda denegada y no se ofrece el editor.

#### Scenario: Retirar el logo
- **WHEN** el oficial confirma la retirada
- **THEN** las siguientes copias se generan sin logo y se conserva la revisión para impedir sobrescrituras atrasadas
- **AND** la bitácora distingue altas, ajustes y bajas sin incluir la imagen ni el nombre de archivo.

### Requirement: Incorporar el logo en las descargas
Tayka GRC SHALL aplicar la presentación actual a las copias autorizadas en Markdown y Word, manteniendo la integridad de los originales y las emisiones.

#### Scenario: Descargar Word
- **WHEN** el lector autorizado exporta un documento Markdown a Word con el logo configurado
- **THEN** el DOCX incluye el PNG incorporado antes del título, alineado según la configuración y con dimensiones proporcionales
- **AND** se reutiliza la misma emisión si no cambió la presentación ni la versión, y al cambiar el logo, posición o tamaño se genera la correspondiente sin sobrescribir la anterior.

#### Scenario: Descargar Markdown con imagen incorporada
- **WHEN** el lector descarga Markdown de la biblioteca o una revisión de una transcripción con logo configurado
- **THEN** la copia contiene la imagen integrada, el texto alternativo, la alineación y las dimensiones, y conserva el contenido Markdown a continuación
- **AND** la interfaz diferencia la copia identificada de la descarga de la fuente sin logo y explica la compatibilidad del lector.

#### Scenario: Cotejar una corrección
- **WHEN** el lector está editando una transcripción o esperando otra revisión
- **THEN** conserva el acceso al adjunto original y la descarga Markdown se ofrece al volver a una revisión guardada para evitar descargar texto diferente al visible.

#### Scenario: Conservar archivos y permisos
- **WHEN** no hay logo o se solicita la fuente original
- **THEN** la descarga mantiene sus bytes originales y el ZIP conserva la fuente exacta junto a la exportación
- **AND** las copias no modifican PDF, evidencias, originales Word, revisiones, estados de aprobación ni el contenido del editor.
- **WHEN** el solicitante carece de acceso a la versión o pierde su autorización
- **THEN** las solicitudes de descarga son denegadas también para las copias con logo.
