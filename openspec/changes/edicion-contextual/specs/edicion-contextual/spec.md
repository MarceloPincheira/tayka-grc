## ADDED Requirements

### Requirement: Descubrimiento y autorización
Tayka GRC SHALL mostrar en el listado las operaciones disponibles sobre datos vigentes y comprobar en el servidor cada permiso sobre el recurso almacenado.

#### Scenario: Editar y volver al mismo contexto
- **WHEN** una persona habilitada abre una acción breve desde un listado filtrado
- **THEN** ve el registro a modificar en un diálogo con los valores actuales
- **AND** los errores permiten corregirlo sin abandonar el formulario y al cancelar o guardar conserva los filtros

#### Scenario: Conservar roles y enlaces
- **WHEN** se busca «vacantes» o «reasignar» desde una cuenta autorizada
- **THEN** se ofrece «Reasignar responsabilidades» en la dirección existente y se omite para quien no puede acceder

### Requirement: Indicadores y mediciones
El sistema SHALL permitir crear y editar indicadores autorizados en un diálogo sin mover la serie entre empresas.

#### Scenario: Corregir un indicador
- **WHEN** se actualiza un nombre, criterio, objetivo o umbral válido
- **THEN** se preservan el identificador y los datos medidos, se registra el cambio y se actualiza la comparación
- **AND** se rechazan el cambio de empresa, la solicitud no autorizada, los nombres duplicados y el cambio de unidad o tipo de una serie que ya tiene mediciones

### Requirement: Reglas, medidas y evidencias
El sistema SHALL facilitar la edición de reglas de empresa y de alcance, así como la modificación de una medida aún sin ejecutar con permiso para todas sus aplicaciones.

#### Scenario: Localizar las operaciones de evidencia
- **WHEN** el oficial consulta las reglas o las programaciones
- **THEN** puede reconocer la acción disponible sin desplegar todas las filas y abrir la edición de reglas junto al listado

#### Scenario: Conservar aplicaciones y pruebas
- **WHEN** se intenta modificar una medida con pruebas, quitar una aplicación o cambiar un registro sin permiso suficiente
- **THEN** se rechaza la modificación y el historial se conserva
- **AND** una medida aún sin ejecutar se puede corregir sin modificar sus aplicaciones
