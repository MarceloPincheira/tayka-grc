## ADDED Requirements

### Requirement: Código y clasificación del activo de inventario
El inventario SHALL identificar activos mediante un código derivado del tipo y permitir elegir su sensibilidad y criticidad mediante selectores.

#### Scenario: Código según el tipo
- **WHEN** se selecciona Información o Sistema al crear o corregir un activo
- **THEN** el formulario informa el código o prefijo que se asignará al guardar
- **AND** el inventario muestra y permite buscar el código con los prefijos INF o SIS y el identificador del registro con un mínimo de cuatro dígitos
- **AND** corregir el tipo cambia solo el prefijo y se conservan las referencias y relaciones del activo
- **AND** un activo histórico sin tipo reconocido muestra el prefijo ACT

#### Scenario: Clasificación de un activo
- **WHEN** se registra o cambia la sensibilidad o criticidad de un activo
- **THEN** la sensibilidad ofrece Pública, Interna, Confidencial y Restringida
- **AND** la criticidad ofrece Baja, Media, Alta y Crítica
- **AND** el servidor rechaza valores nuevos fuera del catálogo
- **AND** un valor histórico se muestra tal como está guardado y se puede conservar al editar otros datos o reemplazar por una opción vigente

### Requirement: Catálogo corporativo de codificaciones
El inventario SHALL administrar tipos y prefijos compartidos por las empresas de la instalación.

#### Scenario: Alta desde el inventario o el formulario
- **WHEN** una cuenta con gestión corporativa abre Codificaciones o usa Nueva codificación junto al tipo del activo
- **THEN** puede guardar un tipo único y un prefijo único de dos a seis letras mayúsculas, con ACT reservado a registros sin un tipo reconocido
- **AND** si abre el alta desde el formulario de un activo, al guardar se selecciona el tipo recién creado y se conservan los campos del activo
- **AND** la configuración se registra en la bitácora

#### Scenario: Corregir o desactivar una codificación
- **WHEN** se modifica una codificación
- **THEN** se puede corregir su tipo y prefijo mientras ningún activo la use
- **AND** se puede desactivar o reactivar sin borrar el registro ni cambiar los códigos de los activos asociados
- **AND** un tipo desactivado se conserva en su ficha y queda fuera de las nuevas selecciones

#### Scenario: Permisos y compatibilidad
- **WHEN** una cuenta solo tiene lectura o gestión de inventario acotada a una empresa
- **THEN** solo puede consultar los códigos de sus activos visibles y usar las opciones vigentes si tiene permiso de edición
- **AND** el servidor deniega la administración del catálogo
- **AND** Información y Sistema se inicializan con sus prefijos anteriores

#### Scenario: Registrar un servicio como activo
- **WHEN** se registra un activo con el tipo Servicio
- **THEN** se puede elegir el tipo desde el catálogo inicial y el código usa el prefijo SER por defecto
- **AND** el registro conserva propietario, custodio, sensibilidad y criticidad como cualquier otro activo
- **AND** si una instalación ya configuró Servicio, conserva su configuración

#### Scenario: Navegar a los servicios desde el inventario
- **WHEN** se navega por Inventario
- **THEN** no se ofrece una pestaña independiente de Servicios ni aparece como destino de pestaña en el buscador
- **AND** las fichas de activos se pueden registrar con tipo Servicio
- **AND** los servicios ya vinculados a contratos, integraciones o dependencias conservan sus registros, permisos y destinos existentes
- **AND** las cuentas autorizadas pueden abrir Servicios vinculados desde la selección de servicio de una integración o contrato

#### Scenario: Consultar vínculos desde el registro
- **WHEN** se abre Inventario o un enlace anterior a su pestaña Dependencias
- **THEN** se muestra el inventario de registros sin una vista de dependencias separada
- **AND** Explorar dependencias abre Impacto y relaciones a partir del registro elegido, con las relaciones visibles y el recorrido existente
- **AND** quien tiene permiso sobre los dos extremos puede crear un vínculo desde el origen o corregir el motivo de un vínculo manual
- **AND** se conservan los vínculos y los enlaces directos a un registro, así como el acceso a servicios vinculados desde contratos e integraciones
