# Spec Delta

## ADDED Requirements

### Requirement: Transcripción enriquecida del original
Tayka GRC SHALL permitir leer y corregir visualmente las transcripciones de Biblioteca conservando la organización del original y la salida Markdown.

#### Scenario: Estructura de Word
- **WHEN** se transcribe un DOCX con títulos numerados, listas y tablas
- **THEN** se conservan su orden, jerarquía, énfasis y texto visible, incluidas las listas y los párrafos dentro de celdas, sin generar filas vacías de encabezado
- **AND** se mantienen las combinaciones horizontales y verticales de las tablas compatibles y se distinguen los encabezados de los datos. El color y tipografía se adaptan a la plantilla.
- **AND** se puede cotejar el texto de encabezado y pie originales separado del cuerpo. El original sigue disponible para cotejar imágenes, disposición de página y campos complejos.

#### Scenario: Revisiones anteriores y corrección
- **WHEN** se abre una extracción automática anterior de Word
- **THEN** se recupera la estructura del original verificado sin exigir otra subida ni sobrescribir el historial. Las correcciones previas se basan en el contenido guardado.
- **WHEN** un gestor corrige una transcripción
- **THEN** puede editar visualmente, cancelar o guardar una nueva revisión cifrada y volver a verla con formato. Se conserva la descarga Markdown y se rechazan bases obsoletas.
- **AND** el PDF y el contenido anterior se presentan con la estructura recuperable. Una conversión limitada se indica y mantiene el acceso al texto disponible.

#### Scenario: Usar la plantilla del documento
- **WHEN** se consulta una transcripción con plantilla compatible
- **THEN** se usa el diseño de la plantilla de ese tipo con datos de la versión, logo, encabezado, pie y control de versiones. El cuerpo proviene del archivo y se excluyen ejemplos y contenido de muestra.
- **AND** el gestor puede usar la transcripción en una nueva versión con una plantilla del mismo tipo. La ficha original permanece intacta hasta guardar un borrador independiente.
- **AND** si falta un diseño compatible se conserva la lectura y corrección en una hoja neutra.

#### Scenario: Privacidad
- **WHEN** se solicita, genera o corrige la representación
- **THEN** se validan en servidor permisos, versión e integridad. Se rechazan objetos arbitrarios, recursos externos y estilos no permitidos. La consulta no aprueba, confirma lectura ni modifica el original o su huella.

### Requirement: Acceso directo a la lectura en Biblioteca
Tayka GRC SHALL mostrar la disponibilidad del contenido por versión separada de aprobación y vigencia.

#### Scenario: Filtrar y abrir
- **WHEN** se consulta la lista
- **THEN** se identifican y filtran Transcrito, Solo archivo y Lectura directa sin depender del color. Los archivos dañados se distinguen.
- **AND** el título abre en un clic la transcripción o lectura disponible de la versión indicada, sin un diálogo de gestión previo. Se puede gestionar la versión por separado.
- **AND** para un archivo sin transcripción se ofrece el original y, si corresponde por formato y permiso, generar y leer. Se actualiza el estado en la lista sin repetir la extracción y se preservan los filtros al volver.
