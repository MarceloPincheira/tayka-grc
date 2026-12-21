# Edición contextual del inventario y de terceros

## ADDED Requirements

### Requirement: Alta y edición desde el listado
El sistema SHALL abrir en un diálogo contextual las altas y la edición de activos, servicios, procesos, proveedores, contratos, clientes, integraciones y dependencias manuales. Cada fila editable tendrá una acción Editar visible sin desplegar su ficha. La operación conservará la categoría, los filtros y la ubicación del usuario.

#### Scenario: Crear o corregir un registro
- **WHEN** una persona autorizada elige Nuevo registro o Editar en la fila de una categoría
- **THEN** se muestra el formulario de alta o la ficha precargada y se mantiene la lista detrás, con una acción para guardar y otra para cancelar.

#### Scenario: Cancelación y validación
- **WHEN** se cancela, se pulsa Escape o se descarta el diálogo desde el fondo
- **THEN** se vuelve al listado sin escribir cambios y con el foco en la acción de origen.
- **WHEN** se rechaza una entrada inválida
- **THEN** el formulario conserva los valores y presenta el error para su corrección.

### Requirement: Corrección sin sustituir registros
El sistema SHALL actualizar el registro existente, conservando su identificador, empresa, cargos, extremos de las relaciones, evidencias e historial. Los cambios de cargo, de vigencia de contratos y de respaldo mantendrán sus flujos específicos.

#### Scenario: Inventario interno
- **WHEN** se corrige el nombre de un activo, servicio o proceso o la clasificación, sensibilidad o criticidad de un activo
- **THEN** se conservan los vínculos existentes y se rechazan nombres duplicados dentro de la misma sociedad y categoría.

#### Scenario: Terceros y relaciones operativas
- **WHEN** se edita la identidad de un cliente o proveedor, el servicio descrito, criticidad o evaluación de un contrato abierto o la API, entorno, permisos, datos u operaciones de una integración
- **THEN** se conservan las partes y el servicio enlazado, las condiciones de acceso y las evaluaciones independientes de otras relaciones. Los usos del proveedor conservan su edición y cierre por empresa.

#### Scenario: Dependencias manuales y calculadas
- **WHEN** se consulta una dependencia
- **THEN** solo se permite corregir el motivo de un vínculo manual si se pueden gestionar sus dos extremos. Los vínculos derivados de contratos e integraciones quedan en consulta.

### Requirement: Autorización y concurrencia de las correcciones
El sistema SHALL verificar el permiso vigente en el servidor según la ficha y la sociedad almacenadas, comprobar la revisión bajo bloqueo y registrar la corrección y el actor de sesión en una transacción, sin copiar los datos ni permisos de las integraciones en la bitácora.

#### Scenario: Permiso insuficiente o revocado
- **WHEN** el usuario solo tiene lectura, se revoca su gestión, intenta operar fuera de sus empresas o intenta editar una identidad compartida sin gestión global
- **THEN** no se ofrece edición sin autorización y la petición directa no modifica datos, aunque se envíen otros identificadores o actor.

#### Scenario: Cierre, datos protegidos y edición concurrente
- **WHEN** se intenta cambiar un contrato finalizado, sustituir un vínculo o guardar sobre una corrección posterior
- **THEN** se rechaza la edición, se conserva la última versión y no se registra una actualización exitosa.

#### Scenario: Encontrar al responsable desde Editar
- **WHEN** se abre la edición de un activo, servicio, proceso o contrato con gestión vigente
- **THEN** se muestran los cargos actuales y se permite iniciar su reasignación en un diálogo desde el editor o desde la ficha desplegada
- **AND** la confirmación del cambio de cargo es independiente, se conserva el borrador de los demás campos y cancelar la reasignación no modifica los datos.

#### Scenario: Distinguir los campos de la fila en móvil
- **WHEN** en una pantalla estrecha se ocultan los encabezados de columna
- **THEN** la fila identifica el cargo y el dato de criticidad o entorno, mantiene Editar accesible y evita mostrar guiones aislados para valores ausentes.
