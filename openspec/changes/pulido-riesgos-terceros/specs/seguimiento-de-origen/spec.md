# Spec Delta

## Purpose

Facilitar el seguimiento de preguntas, entregas, hallazgos y cargas dentro de la información permitida al usuario.

## ADDED Requirements

### Requirement: Origen preciso en cuestionarios y auditorías

El sistema MUST enfocar la pregunta, el paquete o el hallazgo que identifica el enlace dentro de la ficha autorizada.

#### Scenario: Pregunta específica

- **WHEN** se abre una pregunta visible que ya tiene respuesta y existen otras pendientes
- **THEN** el foco llega a esa pregunta y su editor se abre solo si es editable
- **AND** sin destino explícito se mantiene el primer pendiente editable

#### Scenario: Entrega concreta

- **WHEN** el usuario abre una alerta de entrega de un cuestionario revisado o un aviso de bandeja, incluso anterior a este cambio
- **THEN** la pestaña de entregas muestra y enfoca el paquete correspondiente, incluso al repetir la acción

#### Scenario: Hallazgo consultable

- **WHEN** se abre desde una acción un hallazgo visible en la auditoría
- **THEN** el foco llega al hallazgo, incluso en modo de consulta

#### Scenario: Destino ausente

- **WHEN** un enlace a una pregunta, un paquete o un hallazgo no corresponde a un registro disponible en la ficha
- **THEN** se explica que no está disponible sin mostrar datos ajenos ni abrir otro registro en su lugar

### Requirement: Filtros recuperables

El sistema MUST facilitar la recuperación del resultado de búsqueda en los listados consultados.

#### Scenario: Volver al listado

- **WHEN** se abre un cuestionario filtrado, se consulta una versión anterior o su entrega y se vuelve por el enlace de la ficha
- **THEN** se conservan la búsqueda, el tipo y el estado sin trasladar filtros de preguntas a otra ficha

#### Scenario: Creación de borradores

- **WHEN** se guarda un cuestionario o una nueva versión
- **THEN** el formulario termina de guardar, el título recibe el foco y vuelve a estar disponible la creación de otra versión

#### Scenario: Localizar una carga

- **WHEN** se consulta el historial de Excel de una empresa y se indica una plantilla o un número de carga
- **THEN** se listan las coincidencias permitidas, se informa el total y se puede limpiar la búsqueda incluso sin resultados
