## ADDED Requirements

### Requirement: Historial de cambios legible
Tayka GRC SHALL ofrecer una cronología accesible de versiones autorizadas, separada de los controles vinculados y de las revisiones de transcripción.

#### Scenario: Consulta inmediata
- **WHEN** se pulsa Historial en Biblioteca
- **THEN** el historial aparece abierto al principio de la ficha sin desplazarse por el documento, ordenado por versión descendente y con una fila por edición.
- **AND** la ficha normal permite desplegarlo desde arriba. Cada entrada indica número, estado, fecha de creación, elaborador, nota o aviso de ausencia, y aprobación cuando conste. Distingue la edición seleccionada de la vigente. Las observaciones no acreditan aprobación.

#### Scenario: Comparación y navegación
- **WHEN** hay dos versiones consecutivas visibles
- **THEN** se identifican las diferencias comprobables en formato, vigencia y acceso sin inventar cambios de contenido ni extrapolar sobre versiones ocultas.
- **AND** abrir otra versión conserva los filtros y deja su contenido accesible. La edición seleccionada no repite el botón de abrir. Las evaluaciones se agrupan por versión y conservan el destino autorizado.

#### Scenario: Acceso y legibilidad
- **WHEN** se abre la cronología en móvil, escritorio o con teclado
- **THEN** los textos largos se ajustan, las acciones nombran la versión y el estado se entiende sin depender del color.
- **AND** solo se devuelven los nombres de elaboración y aprobación pertinentes de versiones visibles, sin ampliar el historial de lectores ni revelar registros ajenos.

### Requirement: Vista previa acotada
En la ficha de gestión, Tayka GRC SHALL limitar la altura de la vista del contenido en función de la pantalla y conservar una vía de lectura completa.

#### Scenario: Documento extenso
- **WHEN** se consulta una ficha con varias páginas, texto extenso o plantilla
- **THEN** el historial está antes de la vista previa y el contenido tiene desplazamiento interno con teclado en una región identificable de hasta la mitad de la altura visible. Las acciones de gestión quedan fuera de ese desplazamiento.
- **AND** se puede ampliar y reducir el contenido sin recargarlo, perder su edición o cambiar de versión. Al abrir otra ficha vuelve al tamaño compacto. El lector abierto desde el título conserva el tamaño de lectura completo.
