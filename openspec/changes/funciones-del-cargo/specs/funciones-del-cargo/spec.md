## Purpose

Definir las actividades de un cargo desde su propia ficha y facilitar su elección al asignar titulares.

## ADDED Requirements

### Requirement: Funciones del cargo en texto libre
El sistema SHALL permitir al oficial escribir o pegar las funciones de la descripción del puesto en un campo multilínea opcional e independiente de la descripción breve y de las actividades reutilizables.

#### Scenario: Guardar y encontrar un perfil de Recursos Humanos
- **WHEN** se crea o edita un cargo con párrafos, viñetas o saltos de línea, sin seleccionar actividades
- **THEN** el texto del cargo se conserva como texto plano al listar, buscar y reabrir el cargo, sin crear actividades, asignaciones ni permisos
- **AND** la selección de actividades reutilizables está plegada al abrir y se puede usar sin perder el texto escrito

#### Scenario: Compatibilidad y control de cambios
- **WHEN** se actualiza un cargo con texto de funciones
- **THEN** omitir el campo conserva su valor, vaciarlo explícitamente lo elimina, y la bitácora registra el cambio con control de revisión
- **AND** se rechazan las ediciones sin autorización, revisiones antiguas, valores en otros catálogos y textos de más de 12000 caracteres sin modificar las relaciones ni las asignaciones históricas

### Requirement: Funciones dentro de Cargos
El sistema SHALL ofrecer Áreas y Cargos como secciones principales y permitir definir varias funciones al crear o editar un cargo, antes de asignar un titular.

#### Scenario: Crear o reutilizar funciones
- **WHEN** el oficial abre un cargo nuevo o existente
- **THEN** puede buscar y seleccionar funciones existentes, crear una función conservando el borrador, editar su descripción y guardar la relación
- **AND** la lista de cargos muestra sus funciones y permite buscar por ellas

#### Scenario: Acceso anterior y actividades sin vínculo
- **WHEN** se abre el enlace anterior a funciones o una función aún no tiene cargo definido
- **THEN** se puede consultar, buscar, corregir y reutilizar desde Cargos, con aviso de los efectos de editar una función compartida

### Requirement: Perfil del cargo e historial
El sistema SHALL distinguir el perfil declarado del cargo de las funciones que constan en asignaciones anteriores sin crear vínculos implícitos ni cambiar autorizaciones.

#### Scenario: Asignar o cambiar titular
- **WHEN** se selecciona un cargo
- **THEN** las funciones del cargo se distinguen de las demás actividades disponibles y se puede conservar la función original al reemplazar un titular

#### Scenario: Reutilizar o desvincular una función
- **WHEN** se vincula una función a varios cargos o se quita de uno de ellos
- **THEN** se conservan la función, los otros vínculos y todas las asignaciones con sus fechas y funciones previas
- **AND** al editar un cargo sin enviar el campo de funciones se conservan los vínculos existentes

### Requirement: Permisos y consistencia de las relaciones
El sistema SHALL restringir la consulta y modificación de los vínculos al oficial autorizado y comprobar revisión, tipo de catálogo, existencia y unicidad de los vínculos en una operación auditada.

#### Scenario: Entrada inválida o desactualizada
- **WHEN** se envían funciones repetidas o inexistentes, se especifican en otro catálogo o la revisión del cargo ya cambió
- **THEN** se rechaza la modificación completa y se conservan los datos de la revisión anterior

#### Scenario: Usuario sin autorización
- **WHEN** una cuenta sin permisos funcionales intenta consultar o cambiar las relaciones
- **THEN** no recibe la lista ni puede modificar funciones o cargos
