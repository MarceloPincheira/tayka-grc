## ADDED Requirements

### Requirement: Transcripción local de originales por versión
Tayka GRC SHALL permitir consultar una representación Markdown de una versión de Biblioteca en Word DOCX o PDF sin alterar el archivo ni registrar lectura, aprobación o publicación por transcribir.

#### Scenario: Extraer y cotejar
- **WHEN** un gestor solicita la transcripción de un archivo autorizado e íntegro
- **THEN** se conserva el archivo original, se ofrece texto revisable y descarga Markdown para la misma versión y se registra procedencia, estado y autor.
- **AND** una revisión manual conserva los textos anteriores, queda auditada y no sustituye ni certifica el documento fuente.

#### Scenario: Reabrir una versión después de transcribirla
- **WHEN** se genera una transcripción, se corrige y se cierra la ficha del documento
- **THEN** al reabrirla sin recargar la página se ofrece ver la última revisión y su historial sin volver a generar la transcripción.
- **AND** la lectura comprueba el permiso actual y otras versiones sin transcripción siguen ofreciendo su propia generación.

#### Scenario: Límites y páginas sin texto
- **WHEN** el original es ilegible, contiene imágenes sin texto extraíble o excede los límites
- **THEN** se indica el problema o el carácter parcial, sin publicar automáticamente ni generar una copia aparentemente completa. El original íntegro sigue disponible para quienes estén autorizados.

### Requirement: Autorización de representaciones derivadas
Tayka GRC SHALL comprobar la integridad y los permisos sobre la versión original al extraer, consultar, corregir o descargar la copia y evitar que el texto se ejecute como contenido activo.

#### Scenario: Permiso revocado o archivo alterado
- **WHEN** se intenta acceder por identificador después de la revocación o con una fuente dañada
- **THEN** se deniega el acceso a la representación sin exponer el contenido.

#### Scenario: Documento nativo
- **WHEN** la fuente es Markdown
- **THEN** se mantienen la lectura y las exportaciones existentes sin transcribir de nuevo.

### Requirement: Conservación y descarga del ejemplar emitido desde Markdown
Tayka GRC SHALL conservar cifrados los bytes de cada ejemplar Word DOCX o PDF emitido desde Markdown, junto con su huella, la de su fuente, versión, formato, fecha, actor, etiqueta de estado y vigencia de emisión. La descarga individual y la descarga conjunta con el Markdown original deberán entregar el mismo ejemplar para esas condiciones.

#### Scenario: Repetir la descarga y reunir el original con su copia
- **WHEN** una persona autorizada descarga un formato y después solicita el mismo formato junto con su fuente
- **THEN** recibe un ZIP acotado con el Markdown exacto y el mismo archivo binario, sin crear otra versión ni duplicar la emisión aunque coincidan solicitudes
- **AND** se audita cada entrega sin guardar el texto ni el binario en la bitácora.

#### Scenario: Publicación, sustitución y fin de vigencia
- **WHEN** el estado, la etiqueta de la copia o la vigencia de la versión cambian
- **THEN** se conserva el ejemplar histórico y las descargas solo entregan la copia del estado actual, sin reutilizar borradores como documentos publicados ni copias vencidas como vigentes.

#### Scenario: Comprobar el permiso y ambas huellas
- **WHEN** el permiso se retira, se detecta una alteración de la fuente o de la copia, o cambia el estado durante la solicitud
- **THEN** se deniega la entrega individual o conjunta sin exponer contenido, sustituir un ejemplar alterado ni confirmar una lectura.
