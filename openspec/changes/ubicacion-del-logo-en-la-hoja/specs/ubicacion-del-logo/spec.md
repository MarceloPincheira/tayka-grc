## Purpose

Colocar visualmente el logo de grupo al editar plantillas y documentos y conservar la distribución en las copias.

## ADDED Requirements

### Requirement: Mover la imagen en el editor
Tayka GRC SHALL permitir posicionar el logo corporativo directamente sobre la hoja en edición.

#### Scenario: Posicionar con ratón, teclado o pantalla táctil
- **WHEN** se selecciona el logo o se edita la franja que lo contiene
- **THEN** se puede alinear a izquierda, centro o derecha mediante arrastre horizontal o botones, cambiar su ancho entre 40 y 320 px y elegir encabezado, pie, antes o después del contenido
- **AND** en encabezado o pie se puede ubicar encima, debajo o junto al texto, a su izquierda o derecha, sin alterar su alineación ni duplicar la imagen
- **AND** la hoja muestra el resultado y sincroniza los ajustes laterales.

#### Scenario: Cambiar de ubicación en una copia
- **WHEN** un autor autorizado edita un documento con una plantilla que usa el logo
- **THEN** los cambios solo afectan a esa versión, se pueden restaurar sin perder cambios del texto y se recuperan en la siguiente versión
- **AND** cancelar descarta los ajustes tras confirmar y la lectura se muestra sin controles.

### Requirement: Conservar el diseño y sus permisos
Tayka GRC SHALL validar el diseño en el servidor y respetar la imagen de grupo y las restricciones del modelo.

#### Scenario: Proteger el origen
- **WHEN** se intenta cambiar la imagen compartida desde el documento, ocultar o habilitar un logo por fuera del modelo, enviar valores inválidos o acceder sin permiso
- **THEN** se rechaza la operación y se conservan los datos anteriores.

#### Scenario: Exportar un diseño guardado
- **WHEN** se abre o exporta la versión o se previsualiza la plantilla
- **THEN** la hoja, Word y PDF reflejan la colocación sin tapar el texto ni la paginación y Markdown con plantilla conserva zona, ancho y alineación
- **AND** se respeta el diseño anterior cuando falta la propiedad nueva y la fuente Markdown sigue intacta.
