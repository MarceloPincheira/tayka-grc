## ADDED Requirements

### Requirement: Matriz legal legible y consultable
Tayka GRC SHALL presentar cada obligación con identificación, responsable, vigencia, estado, acción y evidencia legibles, con detalle completo sin perder el contexto.

#### Scenario: Herramientas de consulta
- **WHEN** se abre la matriz legal
- **THEN** el título, el número de obligaciones, el buscador específico y los filtros se presentan juntos antes de la tabla, con la acción de alta solo para quien tenga permiso.
- **AND** la última búsqueda de controles se mantiene al volver a la pestaña anterior.
- **AND** en escritorio «Agregar obligación» se alinea con el título y los campos de consulta se mantienen juntos en la fila siguiente. En móvil se permite apilarlos sin perder ninguna acción.

#### Scenario: Obligación extensa
- **WHEN** la persona consulta un texto extenso o un identificador sin espacios
- **THEN** se limita el texto en el listado, el estado, la acción y cada fecha conservan su unidad y la ficha muestra el contenido íntegro, su período, sociedad y vínculo al control.
- **AND** la edición solo se ofrece con permiso y la lectura no provoca cambios.

#### Scenario: Encontrar una obligación y volver
- **WHEN** se busca por norma, artículo, obligación, responsable o control con diferencias de mayúsculas o acentos
- **THEN** se obtiene el subconjunto de filas autorizadas, conservando los filtros de empresa y vigencia al abrir y cerrar el detalle.

#### Scenario: Distinguir la vigencia de la obligación de la fecha de su alcance
- **WHEN** se consulta la matriz legal en una fecha
- **THEN** la vista explica que la fecha selecciona alcances y presenta por defecto todas sus obligaciones autorizadas
- **AND** permite seleccionar solo vigentes, vencidas o futuras al mismo corte, incluyendo ambos extremos del período para las vigentes, sin perder la búsqueda, el país, la empresa ni el alcance
- **AND** al cambiar la fecha se recalcula la selección y al limpiar los filtros vuelven a mostrarse todas las obligaciones visibles.

#### Scenario: Respaldo ausente o sin permiso de consulta
- **WHEN** la obligación carece de identificador de evidencia visible para la persona que consulta
- **THEN** el listado y el detalle muestran «Sin evidencia visible» sin revelar la existencia, identidad ni ubicación de un posible archivo.

### Requirement: Tablas operables en pantallas estrechas
Tayka GRC SHALL ajustar las tablas compartidas y las de Cumplimiento a su contenedor sin fragmentar los botones ni los indicadores de estado.

#### Scenario: Ancho reducido
- **WHEN** una tabla tiene menos espacio que sus columnas
- **THEN** se presentan filas etiquetadas o desplazamiento interno donde corresponda, sin desbordar la página ni solapar acciones.
