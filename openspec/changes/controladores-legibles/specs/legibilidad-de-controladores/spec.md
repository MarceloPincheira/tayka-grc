## Purpose

Hacer que un desarrollador o asistente pueda rastrear una petición, entender una regla y localizar su prueba sin descifrar transformaciones y consultas mezcladas.

## ADDED Requirements

### Requirement: Responsabilidad de la capa HTTP
Los controladores de cada módulo SHALL identificar al actor, recibir entradas, delegar operaciones con nombres del dominio y devolver la respuesta. Las consultas compuestas y las transacciones deben quedar fuera de los controladores.

#### Scenario: Lectura del código de una ruta
- **WHEN** se sigue una ruta de un módulo hasta su controlador
- **THEN** las operaciones se pueden seguir desde el método HTTP hasta las consultas, acciones o servicios del módulo sin acceso directo a la fachada DB ni construcción de consultas de Eloquent en el controlador
- **AND** los nombres identifican el propósito de cada paso y se separan validación, filtrado, escritura y presentación.

#### Scenario: Revalidación de la sesión al generar una vista previa
- **WHEN** se ha generado una vista previa de plantilla y los permisos del solicitante han podido cambiar
- **THEN** se recarga el actor y se comprueba el permiso antes de entregar el archivo, sin recargar modelos desde el controlador.

#### Scenario: Acceso común a las pantallas
- **WHEN** el middleware comprueba una sesión, procesa el segundo factor o prepara la navegación compartida
- **THEN** delega consultas y bloqueos fuera de HTTP, conserva la vigencia de la sesión y serializa el consumo del código en la misma transacción
- **AND** los destinos del menú conservan el orden, los permisos por recurso y empresa y las restricciones de las auditorías y el inventario.

### Requirement: Equivalencia de las operaciones
El sistema SHALL conservar rutas, validaciones, ámbitos de acceso, transacciones, bitácora, claves y tipos de las respuestas.

#### Scenario: Consulta de controles
- **WHEN** un actor abre la matriz con filtros por empresa, fecha, control o alcance
- **THEN** se conserva el denominador corporativo, los permisos de las celdas, la visibilidad de acuerdos y la ocultación de versiones sin acceso
- **AND** una decisión de un período terminado sigue disponible para lectura sin ofrecer edición.

#### Scenario: Acuerdos en la matriz
- **WHEN** varios controles con acuerdos resueltos se consultan para distintas empresas
- **THEN** se leen los acuerdos del conjunto en una consulta y se agrupan sus acciones por empresa, sin repetir una consulta por cada celda
- **AND** cada celda recibe solo acuerdos resueltos del control y acciones permitidas de su empresa.

#### Scenario: Controles sin acuerdos
- **WHEN** la matriz incluye controles sin asuntos resueltos
- **THEN** la consulta de acuerdos omite las comprobaciones adicionales de permisos por empresa de esos controles y devuelve listas vacías.

#### Scenario: Delegación entre capas
- **WHEN** se consulta o modifica una entidad, se descarga un archivo o se autoriza una sesión
- **THEN** se mantienen los requisitos de autorización, el orden de las validaciones sensibles, los efectos transaccionales y el resultado HTTP de la operación.
