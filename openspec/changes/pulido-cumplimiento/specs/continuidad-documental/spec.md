## Purpose

Conservar el documento seleccionado entre la biblioteca, la revisión y la preparación opcional de un fragmento.

## ADDED Requirements

### Requirement: Direcciones de lectura y gestión

La biblioteca SHALL representar en la dirección exactamente la versión o lectura abierta.

#### Scenario: Cambio de versión o lectura y cierre
- **WHEN** se abre una lectura o una versión, se cambia de versión en el historial o se cierra el lector
- **THEN** la dirección corresponde a la selección actual o a su listado al cerrar, sin perder el contexto visual ni acumular entradas

#### Scenario: Enlace no disponible
- **WHEN** el enlace identifica una versión o lectura ausente, repetida o mal formada
- **THEN** se avisa sin abrir otra versión ni revelar información del registro

### Requirement: Consulta entre revisión y biblioteca

El sistema SHALL permitir consultar la misma versión en la otra vista cuando corresponda.

#### Scenario: Consultar la otra vista durante el trabajo
- **WHEN** se revisa una versión o se consulta en Biblioteca una versión revisable y se dispone de navegación a Revisión
- **THEN** un enlace identificado abre esa versión en otra pestaña conservando el trabajo original

#### Scenario: Buscar una revisión
- **WHEN** se busca por código DOC o por título con espacios externos o sin tildes
- **THEN** las coincidencias muestran código y número de versión y se puede limpiar la búsqueda incluso sin resultados

### Requirement: Preparar la revisión opcional de un archivo

Asistencia local SHALL permitir preparar el archivo de incorporación sin transcribir el ID ni enviar contenido automáticamente.

#### Scenario: Elección del archivo desde el lote
- **WHEN** se sigue el enlace de un archivo con texto
- **THEN** se conserva el lote en otra pestaña, se despliega el formulario con el archivo seleccionado y se pide elegir una conexión apta para contenido restringido o se explica qué falta

#### Scenario: Enlace ambiguo o con otra operación
- **WHEN** faltan datos válidos, hay identificadores repetidos o la dirección ya contiene una conexión o código de autorización
- **THEN** la dirección no preselecciona un archivo de incorporación

#### Scenario: Cancelación
- **WHEN** se cancela la revisión de un archivo o material de capacitación antes de autorizar
- **THEN** se vuelve a la selección de conexión con la misma referencia, sin transferir texto ni consentimiento
