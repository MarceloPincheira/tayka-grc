## Purpose

La lectura continua permite revisar la distribución de una versión antes de descargar el documento con su plantilla.

## ADDED Requirements

### Requirement: Ancho de lectura según el papel
Tayka GRC SHALL mostrar la hoja centrada al ancho del papel según su orientación y conservar sus márgenes laterales cuando quepa en pantalla, tanto en Biblioteca y Mis lecturas como en la ficha de versión.

#### Scenario: Ancho suficiente para la hoja
- **WHEN** se abre una versión con plantilla A4 vertical y márgenes laterales de 20 mm en un escritorio de 1440 px
- **THEN** la hoja mide 210 mm y la tabla de versiones ocupa los 170 mm útiles, con una tolerancia de un píxel CSS.
- **AND** la huella SHA-256 cabe en una línea. La ficha mantiene su límite inicial del 45 % de altura y la vista PDF permite consultar la paginación.

#### Scenario: Pantalla más estrecha que la hoja
- **WHEN** se reduce el ancho del lector hasta un móvil de 360 px
- **THEN** el documento se adapta al espacio disponible, los datos de versión y la huella se pueden leer completos y el diálogo queda sin desplazamiento horizontal.

### Requirement: Ficha única de la versión
En Biblioteca → Documentos, Tayka GRC SHALL abrir un único diálogo centrado con el contenido, el historial y las acciones autorizadas de la versión elegida.

#### Scenario: Lectura y gestión
- **WHEN** se pulsa el título, el acceso a la publicación vigente o Ver versión
- **THEN** el historial de cambios está plegado al principio del mismo diálogo y se puede desplegar con teclado sin volver a cargar el contenido.
- **AND** el título da prioridad a la lectura completa y Ver versión a la vista compacta. Ambas permiten alternar el tamaño sin cambiar de versión.

#### Scenario: Consulta de cambios
- **WHEN** se elige Historial en la fila
- **THEN** la misma ficha abre el historial desplegado. Al elegir otra edición, muestra su contenido con el historial plegado y señala la versión seleccionada al desplegarlo otra vez.
- **AND** Ver controles sigue abriendo las evaluaciones vinculadas. Al cerrar se mantienen los filtros y vuelve el foco al origen si sigue disponible.

#### Scenario: Original y transcripción
- **WHEN** se abre un archivo con transcripción disponible
- **THEN** el mismo diálogo permite consultar la copia y distingue las revisiones de texto de las versiones del documento. Una corrección en curso queda protegida de descartes involuntarios.
- **AND** abrir el historial o la ficha nunca genera una transcripción. Solo una solicitud explícita y autorizada permite generarla en la misma ventana. Mis lecturas conserva el alcance de la versión asignada.
