## ADDED Requirements

### Requirement: Catálogos editables

El sistema SHALL ofrecer al oficial listas separadas y buscables de áreas, cargos y funciones y permitir crear o modificar nombre y descripción.

#### Scenario: Función asignada

- **WHEN** el oficial corrige una función existente
- **THEN** se conserva el identificador, la vigencia y el titular de sus asignaciones
- **AND** se muestra la descripción al elegir la función

#### Scenario: Conflicto o falta de permisos

- **WHEN** se intenta editar una revisión desactualizada, duplicar un nombre o guardar sin permiso
- **THEN** se conserva la entrada y se indica el error

#### Scenario: Cambio de identidad durante una importación

- **WHEN** se reasigna el nombre de un cargo entre la previsualización y la aplicación de un Excel
- **THEN** la revisión anterior no permite aplicar la carga
