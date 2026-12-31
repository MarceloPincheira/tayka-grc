## Purpose

Separar la aplicación empresarial de la ley del control que ayuda a cumplirla y seleccionar destinos del grupo sin repetir cada combinación de control, servicio y empresa.

## ADDED Requirements

### Requirement: Obligaciones por empresa
La matriz legal SHALL permitir crear y editar obligaciones seleccionando empresas mediante casillas, sin pedir un control, país ni alcance operativo.

#### Scenario: Grupo definido
- **WHEN** el usuario abre el alta en una instalación con grupo o declaración del grupo
- **THEN** se proponen todas las empresas autorizadas del grupo, incluidas las que carecen de decisiones, y se identifica la selección efectiva
- **AND** puede desmarcar y volver a marcar sociedades individualmente o en bloque y debe conservar al menos una
- **AND** en una instalación sin grupo no se amplía automáticamente a múltiples sociedades

#### Scenario: Edición e historial
- **WHEN** se abre una obligación para editarla aun con filtros activos
- **THEN** se recuperan solo las empresas asignadas y autorizadas sin extender de nuevo al grupo
- **AND** se puede ampliar o reducir ese conjunto sin duplicar obligaciones, conservando las referencias y los respaldos de cada sociedad y la trazabilidad de los cambios
- **AND** un respaldo o vínculo histórico de una empresa no se copia a otra y se puede conservar aun si no se ve su archivo

#### Scenario: Acceso y consultas
- **WHEN** se intenta guardar un conjunto vacío, duplicado, ajeno o sin permiso
- **THEN** se rechaza de forma atómica sin cambiar otras empresas y se protegen los destinos que el usuario no puede modificar
- **AND** la matriz, búsqueda, filtros, exportación, consulta asistida, importación y responsabilidades contemplan obligaciones propias sin control y respetan el alcance autorizado y la vigencia que corresponda

#### Scenario: Acciones visibles al seleccionar empresas
- **WHEN** el formulario de una obligación supera el alto de la pantalla de escritorio o móvil
- **THEN** la selección de empresas y el botón de guardado se pueden consultar juntos sin cubrir la casilla enfocada
- **AND** el formulario permite cancelar sin guardar los cambios

### Requirement: Controles en operaciones de grupo
Las operaciones en bloque SHALL presentar el control una vez y permitir excepciones por empresa con casillas accesibles, manteniendo destino, período, servicio y autorizaciones.

#### Scenario: Aplicabilidad
- **WHEN** se decide un control en un servicio declarado del grupo
- **THEN** se proponen todas las sociedades del servicio y se puede limitar la decisión a un subconjunto no vacío sin modificar la declaración
- **AND** se comprueba que las sociedades pertenecen al servicio y que el actor tiene permiso sobre cada destino, sin duplicar decisiones

#### Scenario: Evidencia, medidas y madurez
- **WHEN** se elige un control compartido al solicitar evidencias, definir una medida o seleccionar controles para madurez
- **THEN** se pueden seleccionar sus destinos elegibles en bloque y ajustar por empresa con casillas sin duplicar el control en la lista
- **AND** se distinguen los servicios y períodos de una misma empresa y se respetan destinos de origen, límites y vínculos fijos al editar
- **AND** el componente funciona con teclado y en pantallas estrechas y no extiende a todo el grupo una operación individual existente
