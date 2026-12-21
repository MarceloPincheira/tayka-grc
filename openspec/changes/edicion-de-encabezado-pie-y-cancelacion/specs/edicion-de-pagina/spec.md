## Purpose

Ajustar el encabezado y el pie directamente en la hoja y salir de la edición con una decisión explícita.

## ADDED Requirements

### Requirement: Editar las franjas de página
Tayka GRC SHALL permitir modificar independientemente encabezado y pie desde la página de diseño, incluso si están vacíos.

#### Scenario: Cambiar el modelo compartido
- **WHEN** el OSI edita el encabezado o pie de la plantilla
- **THEN** puede escribir, insertar campos en el cursor y elegir fuente, tamaño, color, negrita, cursiva y alineación para cada bloque
- **AND** la vista previa PDF y las nuevas revisiones reflejan los cambios sin sustituir las anteriores.

#### Scenario: Personalizar únicamente un documento
- **WHEN** un gestor autorizado modifica el encabezado o pie de un documento con plantilla, incluso si borra el texto
- **THEN** se conserva en su versión y se recupera al revisarla o crear la siguiente, con opción de restaurar la franja original de la plantilla
- **AND** se mantienen la plantilla compartida, los demás documentos, el logo y las secciones protegidas.
- **AND** Word y PDF reflejan texto, estilo y paginación y Markdown con plantilla conserva el texto sin páginas ficticias.

#### Scenario: Mantener aislamiento y compatibilidad
- **WHEN** se envía una franja sin diseño, con campos desconocidos, estilos inválidos o cambios de secciones protegidas
- **THEN** el servidor rechaza la operación y no registra la versión
- **AND** las versiones anteriores sin personalización mantienen su presentación y las vistas de lectura no permiten editar.

### Requirement: Cancelar de forma explícita
Tayka GRC SHALL mostrar Cancelar junto a Guardar al crear o modificar plantillas y documentos.

#### Scenario: Seguir editando o descartar
- **WHEN** se pulsa Cancelar
- **THEN** se solicita confirmación antes de salir, incluso si todavía no se hicieron cambios
- **AND** rechazar la cancelación conserva el formulario y el contenido, y confirmarla lo cierra sin guardar ni enviar el formulario.

#### Scenario: Cerrar por otros medios
- **WHEN** se pulsa la equis, Escape o el fondo con cambios pendientes
- **THEN** se solicita la misma confirmación una sola vez y se respeta la respuesta
- **AND** no se puede cancelar un guardado en curso ni se pide confirmación al guardar con éxito.
