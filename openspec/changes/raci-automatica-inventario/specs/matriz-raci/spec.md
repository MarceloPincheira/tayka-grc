## Purpose

Mostrar la cobertura de responsabilidades del inventario actual junto con las actividades RACI creadas por el OSI.

## ADDED Requirements

### Requirement: Cobertura automática del inventario
La matriz SHALL incluir una fila automática por activo, proceso y proveedor aunque falten cargos y actividades. Usará R para el custodio y A para el propietario de la ficha. Mostrará qué cargos faltan sin exigir C ni I a estas filas.

#### Scenario: Activos y proveedores con y sin cargos
- **WHEN** el OSI abre la matriz con fichas completas, parciales o sin cargos
- **THEN** ve los nombres, las empresas de los activos, los cargos correspondientes y las asignaciones pendientes, incluso si una ficha antigua reúne R y A

#### Scenario: Proveedor con varias relaciones
- **WHEN** un proveedor tiene servicios o contratos en una o más empresas
- **THEN** aparece una sola fila automática con sus cargos corporativos sin deducirlos de un contrato, servicio o persona

### Requirement: Convivencia con actividades y autorizaciones
La matriz SHALL diferenciar el inventario actual de las actividades versionadas, conservar los permisos de organización y evitar alterar registros al consultarla.

#### Scenario: Consulta tras una reasignación
- **WHEN** se cambia un cargo de inventario y el OSI vuelve a abrir la matriz con historial
- **THEN** la fila de inventario refleja el cargo actual una vez y las actividades conservan su vigencia y sus cargos
- **AND** las versiones manuales cerradas son de solo lectura

#### Scenario: Filtros y orden
- **WHEN** se filtra por tipo, se busca por nombre, empresa o cargo o se ordena por una cabecera
- **THEN** las filas automáticas participan en la búsqueda y el orden, mantienen su identidad y se distinguen en el recuento

#### Scenario: Consulta sin permiso
- **WHEN** una cuenta carece de autorización funcional para consultar la matriz
- **THEN** la respuesta de organización no revela el inventario ni sus responsabilidades

#### Scenario: Navegación móvil con asignaciones parciales
- **WHEN** la matriz incluye varios cargos y cruces sin asignación en una pantalla estrecha
- **THEN** el desplazamiento horizontal queda dentro de la tabla, las cabeceras son accesibles por teclado y los lectores de pantalla identifican los cruces vacíos

### Requirement: Separación de ejecución y propiedad
El sistema SHALL impedir que un mismo cargo asuma R y A en una actividad o la custodia y propiedad de un mismo activo, proceso o proveedor. La regla se aplica por fila y por cargo. No impide tener otro rol C o I ni exige completar cargos opcionales.

#### Scenario: Registro, edición y reasignación
- **WHEN** se intenta guardar una pareja de cargos iguales desde un formulario, una API, una importación o una reasignación
- **THEN** se explica el conflicto y el servidor impide la nueva coincidencia también al recibir solo uno de los dos cargos
- **AND** una reasignación masiva no aplica un propietario que coincida con el custodio

#### Scenario: Actividad manual
- **WHEN** se intenta crear una actividad o sustituir su versión con el mismo cargo en R y A
- **THEN** la interfaz avisa, el servidor rechaza el cambio y se conserva la versión vigente sin generar historial ficticio

#### Scenario: Datos preexistentes
- **WHEN** existen fichas o actividades con el mismo cargo en R y A
- **THEN** la matriz conserva ambas asignaciones, marca el conflicto como «Por revisar» y permite filtrar todos los casos incluidos los procesos
- **AND** se permite corregirlo y editar otros atributos sin nuevas coincidencias ni cambios automáticos de cargo

#### Scenario: Corrección de una ficha
- **WHEN** se sustituye uno de los cargos por otro distinto o se retira una asignación opcional
- **THEN** tras guardar, el registro deja de figurar entre los conflictos y se conservan su historial y la atribución del cambio

#### Scenario: Datos sintéticos de evaluación
- **WHEN** se generan los ejemplos de evaluación de controles
- **THEN** los activos y procesos de ejemplo usan cargos distintos para propiedad y custodia

#### Scenario: Reversión de una corrección de archivo
- **WHEN** la reversión de una importación restauraría la misma propiedad y custodia
- **THEN** se conserva la distribución corregida y se informa el motivo del bloqueo

#### Scenario: Intercambio de ambos cargos desde un archivo
- **WHEN** la importación cambia ambos cargos y la pareja final es distinta aunque uno reemplaza al otro
- **THEN** se aplica la pareja completa de forma atómica y se comprueban los valores anteriores sin dejar estados intermedios

### Requirement: Edición directa de filas automáticas
La matriz SHALL permitir al OSI con permiso sobre la ficha editar desde cualquier fila automática al custodio (R) y al propietario (A). La ficha de inventario será la única fuente de estas asignaciones.

#### Scenario: Asignación y corrección sin salir de la matriz
- **WHEN** se elige «Cambiar responsables» en un activo, proceso o proveedor con o sin cargos
- **THEN** se identifica la ficha, se precargan ambos cargos y se advierte que se actualiza el inventario
- **AND** se permite asignar o intercambiar cargos distintos, respetar asignaciones obligatorias y retirar solo las opcionales, sin alterar las actividades manuales, las prestaciones ni los demás datos de la ficha

#### Scenario: Actualización de la matriz y del inventario
- **WHEN** se guardan los cambios
- **THEN** ambas asignaciones se aplican en una sola transacción con bitácora y la matriz muestra las nuevas columnas, letras y pendientes sin recarga manual ni filas duplicadas
- **AND** se mantienen filtros y orden, se confirma el guardado aunque la fila deje de cumplir el filtro y la ficha refleja la misma distribución tras recargar

#### Scenario: Edición denegada o basada en información anterior
- **WHEN** falta autorización de organización o de inventario, se intenta cambiar otro tipo de recurso, hay cargos inválidos o iguales o cambió alguna de las asignaciones desde que se abrió el editor
- **THEN** el servidor rechaza la operación sin escrituras parciales y la interfaz permite identificar un conflicto de edición sin sobrescribir el cambio anterior

#### Scenario: Evidencia de cambios en las fichas
- **WHEN** se modifican los cargos de una ficha de activo, proceso o proveedor
- **THEN** el evento de datos permite contrastar los identificadores anteriores y nuevos de propiedad y custodia, incluso en un intercambio, y mantiene ocultos los nombres

### Requirement: Coherencia de asignaciones
El sistema SHALL respetar la versión de las actividades manuales y ofrecer la misma posibilidad de retirar la custodia opcional de proceso en Inventario y en la matriz.

#### Scenario: Retirar una custodia opcional desde Inventario
- **WHEN** se edita una custodia de proceso desde Inventario y se elige explícitamente «Sin asignar»
- **THEN** se retira el cargo tras comprobar el anterior y la matriz muestra la custodia pendiente sin afectar al propietario
- **AND** omitir el valor nuevo o retirar un cargo obligatorio no modifica la ficha

#### Scenario: Edición simultánea de una actividad
- **WHEN** el OSI intenta guardar una distribución manual sobre una versión sustituida por otra, o repetir la distribución actual
- **THEN** el sistema preserva la versión vigente y evita generar una versión histórica sin cambios
- **AND** si la versión cambió, se avisa de la necesidad de revisar el reparto vigente

### Requirement: Consulta e información en el inventario
El sistema SHALL permitir al OSI autorizado editar también C (Se consulta) e I (Se informa) por activo, proceso y proveedor, sin crear una actividad ni cambiar otra asignación de forma implícita.

#### Scenario: Editar el reparto completo
- **WHEN** se abre «Cambiar responsables» en una fila automática
- **THEN** el diálogo identifica el inventario y el elemento y precarga R, A, C e I de esa ficha
- **AND** se puede asignar, sustituir y retirar C o I de forma independiente o junto con R y A, manteniendo la separación entre R y A

#### Scenario: Persistencia y visibilidad
- **WHEN** se guarda un cambio autorizado y se vuelve a consultar la matriz
- **THEN** la única fila automática refleja los cuatro cargos en las columnas, búsqueda, orden y editor, y los cargos asignados participan en vacantes de su ámbito
- **AND** C e I vacíos no generan pendientes, los cambios de inventario en R o A conservan C e I y las actividades y prestaciones permanecen independientes

#### Scenario: Integridad y compatibilidad
- **WHEN** el cliente omite C e I por completo
- **THEN** se conservan sus asignaciones y los datos anteriores a la migración continúan sin C ni I hasta su asignación explícita
- **WHEN** falta permiso, un cargo es inválido, falta la pareja de valores nuevo y anterior o algún valor anterior ya cambió
- **THEN** se rechaza la operación completa sin escrituras parciales
- **AND** los cambios válidos quedan en bitácora con identificadores anteriores y nuevos, sin exponer nombres

### Requirement: Información general por fila
El sistema SHALL ofrecer «Todos los demás cargos» en I al editar cada activo, proceso o proveedor y al crear o editar una actividad manual. La regla es optativa e independiente por fila y conserva los permisos y asignaciones existentes.

#### Scenario: Seleccionar y consultar la cobertura
- **WHEN** se elige «Todos los demás cargos» en I
- **THEN** se anticipan el número y los nombres de los cargos incluidos, excluyendo siempre R, A y C, aunque alguno falte, se repita o cambie
- **AND** al guardar y volver a abrir se conserva el modo y se muestra I por cargo en la misma fila, con búsqueda y orden coherentes, incluso si aún no quedan destinatarios

#### Scenario: Cambio de catálogo o de asignación
- **WHEN** se incorpora un cargo, se modifica un responsable desde la ficha o se revisa la distribución de una actividad vigente
- **THEN** el reparto general vigente se recalcula con el catálogo al consultar la matriz
- **AND** al sustituir una actividad se conserva el reparto de la versión cerrada y los cambios posteriores de catálogo no lo amplían

#### Scenario: Desactivar la regla y proteger cambios
- **WHEN** se vuelve a elegir un cargo concreto o se deja I sin asignar en inventario
- **THEN** la regla se retira solo en la fila editada y se audita la transición, incluso sin cambiar un identificador de cargo
- **AND** se rechazan la selección individual simultánea, la edición sin permisos, los datos incompletos y la edición de inventario basada en un modo anterior obsoleto sin escrituras parciales

#### Scenario: Alcance de la información
- **WHEN** un cargo recibe I únicamente por la regla general
- **THEN** la regla no concede accesos ni crea avisos individuales, revisiones masivas de acceso, vacantes adicionales o constancias de lectura
- **AND** se conservan los controles y la revisión de titulares de cargos explícitos de las actividades

### Requirement: Selección múltiple y excepciones por fila
El sistema SHALL permitir al OSI autorizado seleccionar varios cargos en C e I y excluir cargos de la distribución general, independientemente en cada activo, proceso, proveedor y actividad manual.

#### Scenario: Seleccionar y revisar el reparto
- **WHEN** el OSI crea o edita una actividad o cambia los responsables de una ficha de inventario
- **THEN** puede buscar, elegir y retirar varios consultados mediante casillas y etiquetas. Se mantienen R y A distintos, y la consulta obligatoria en actividades
- **AND** en I puede elegir «Sin asignar», «Cargos específicos» con al menos uno o «Todos los demás cargos» con «Excepto estos cargos» opcional
- **AND** se ven cantidad y nombres antes de guardar y se conserva la selección al reabrir, con teclado, en escritorio y móvil

#### Scenario: Recalcular y mantener las excepciones
- **WHEN** se elige la regla general con ocho cargos, R, A, dos C distintos y una excepción
- **THEN** quedan tres I. La excepción muestra «Excluido» y se distingue de una celda sin asignar. Al crear otro cargo quedan cuatro I sin perder la excepción
- **AND** se descuenta la unión de R, A, todas las C y las excepciones aunque cambie el inventario. El resultado puede quedar vacío
- **AND** las listas específicas conservan solo los cargos elegidos y la modalidad sin asignar conserva cero. La matriz respeta filtros, orden, búsqueda y las demás filas

#### Scenario: Excluir desde la celda o volver a incluir
- **WHEN** se pulsa una I de una distribución general vigente
- **THEN** se indica el cargo, el elemento con su número, su empresa cuando corresponde, el número y nombre de la actividad si es manual y la distribución resultante. Cancelar conserva todo y confirmar excluye únicamente ese cargo de esa fila
- **AND** el editor permite quitar la excepción y se restituye la I si sigue siendo elegible. La operación directa no se ofrece en versiones cerradas ni para listas específicas

#### Scenario: Conservar el historial y el ámbito
- **WHEN** se reemplaza una actividad con varios C, varios I o excepciones
- **THEN** la versión cerrada conserva su reparto efectivo, con las exclusiones aplicadas en el momento del cierre
- **AND** solo las asignaciones explícitas vigentes cuentan para vacantes y revisiones de acceso. La marca I no concede permisos ni envía comunicaciones o acredita lectura

#### Scenario: Integridad, compatibilidad y denegaciones
- **WHEN** se guarda el reparto
- **THEN** se validan la autorización y la ficha, los identificadores, listas completas sin duplicados, exclusividad de modos y la vigencia de todos los valores anteriores
- **AND** se rechazan I específicas superpuestas con R, A o C en nuevas selecciones, excepciones fuera del modo general, clientes que perderían datos adicionales y ediciones obsoletas, sin escrituras parciales
- **AND** se conservan asignaciones antiguas. Reordenar listas no crea cambios. La bitácora permite reconstruir cambios de cargos y excepciones con identificadores y actor, sin nombres

#### Scenario: Historial de la ficha
- **WHEN** se modifica el reparto de C, I o sus excepciones en una ficha
- **THEN** el historial lo identifica como un cambio de responsabilidades RACI y conserva la propiedad de la ficha sin confundir una excepción con un cambio de propietario

#### Scenario: Reasignar desde otra pantalla sin solapar cargos informados
- **WHEN** una edición de ficha, una reasignación o una importación asigna R o A a un cargo que ya está en la lista específica I de esa misma fila
- **THEN** el sistema rechaza el nuevo solapamiento sin escrituras parciales e indica que se debe ajustar la distribución en la matriz
- **AND** el OSI puede actualizar simultáneamente R, A e I en la matriz. Las excepciones se conservan y la regla general se recalcula sin impedir la reasignación
- **AND** al previsualizar un lote con ese conflicto se muestra el motivo y la indicación de corregirlo en RACI. Los errores de permisos conservan el aviso genérico.

#### Scenario: Activar el bloque completo de un cargo
- **WHEN** el OSI pulsa la casilla, el nombre o el espacio libre del bloque resaltado en consultados, informados o excepciones de una ficha o actividad
- **THEN** todo el bloque actúa como una única casilla y alterna solo ese cargo una vez por clic o toque, sin cerrar la lista ni borrar la búsqueda
- **AND** se actualizan las etiquetas y el recuento. La casilla conserva su nombre accesible y el foco visible en el bloque, Espacio alterna la selección y Escape vuelve al selector.
- **AND** el botón que abre la lista incluye tanto el campo como la indicación visible de selección en su nombre accesible.

#### Scenario: Pasar de la selección táctil al teclado
- **WHEN** se toca un cargo y se pulsa Espacio inmediatamente sobre la casilla enfocada, incluso si se mantiene la tecla pulsada
- **THEN** la selección cambia una sola vez al soltar Espacio. La repetición automática de la tecla no altera el recuento.
- **AND** si el foco abandona la casilla antes de soltar la tecla, se cancela esa pulsación. El filtro permanece disponible.
