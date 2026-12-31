## Purpose

Evitar indicadores de foco solapados en controles compuestos sin perder la referencia visual de teclado en Tayka GRC.

## ADDED Requirements

### Requirement: Foco integrado en el área de búsqueda

Los buscadores de los selectores, de la guía y de la cabecera SHALL señalar la superficie de búsqueda completa con un indicador único y contrastado que incluya la lupa o el contenido auxiliar, sin dibujar un rectángulo interior alrededor del texto.

#### Scenario: Abrir y cerrar un selector

- **WHEN** se abre el selector de país en Controles o una lista de cargos y se escribe en su búsqueda
- **THEN** hay un único indicador de al menos dos píxeles en la fila completa, separado de las opciones e independiente del cursor
- **AND** el foco se distingue de la elección, se puede recorrer la lista y Escape vuelve al control de apertura

#### Scenario: Operar el buscador de cabecera

- **WHEN** la entrada de búsqueda recibe el foco y se pulsa Tab para ir a la acción siguiente
- **THEN** el indicador se desplaza de la superficie de escritura a la acción correspondiente sin duplicarse ni desplazar contenido

### Requirement: Foco coherente y adaptable

Los controles de formulario y editores compartidos SHALL conservar una única referencia visual de foco, compatible con la validación, los botones internos y las preferencias de accesibilidad.

#### Scenario: Navegar en modos de accesibilidad

- **WHEN** se navega por el campo, su zona de edición o su acción auxiliar en escritorio o móvil
- **THEN** el indicador se ajusta a la superficie enfocada sin solapamientos, mantiene el contraste en ambos temas y se refuerza hasta tres píxeles con mayor contraste o colores forzados
- **AND** los errores siguen siendo identificables y el control conserva sus dimensiones

### Requirement: Integridad de las señales de estado

Las señales compartidas SHALL respetar las marcas de selección propias de matrices y mantener unida cada cifra a su signo de porcentaje en la tabla de Controles.

#### Scenario: Revisar selecciones y porcentajes

- **WHEN** se selecciona una celda en una matriz o se lee la cobertura en una columna estrecha
- **THEN** la celda seleccionada mantiene su marco y el porcentaje salta de línea como unidad
