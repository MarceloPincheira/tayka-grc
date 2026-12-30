## Purpose

Encontrar la sección adecuada y resolver las tareas personales desde cualquier pantalla.

## ADDED Requirements

### Requirement: Agenda personal visible y completa
El sistema SHALL ofrecer Mi trabajo en el menú y la búsqueda e incluir las capacitaciones pendientes del titular vigente.

#### Scenario: Curso personal
- **WHEN** una persona con asignación vigente tiene un curso pendiente
- **THEN** el menú identifica Mi trabajo y la agenda muestra una sola entrada con el título, plazo y acceso a su propia capacitación

#### Scenario: Protección y cierre
- **WHEN** el curso ya está aprobado, la asignación dejó de ser vigente o solo hay pendientes de otras personas
- **THEN** ese curso queda fuera de la agenda incluso con acceso de gestión

#### Scenario: Localizar una tarea en una agenda larga
- **WHEN** se combinan un texto sin tildes y un tipo de tarea
- **THEN** Agenda, Semana y Mes comparten la selección y el conteo de coincidencias, permiten limpiar el filtro y distinguen la ausencia de resultados de una agenda vacía

### Requirement: Búsqueda con destino preciso
El buscador SHALL ofrecer secciones autorizadas mientras se escribe y mostrar los mismos destinos al enviar.

#### Scenario: Ir directamente a una pestaña
- **WHEN** el usuario busca procesos, servicios, activos, dependencias, plantillas, documentos, lecturas, perfil, calendario, nómina o capacitaciones
- **THEN** llega al destino correspondiente con una pestaña que puede usar y sin ofrecerle categorías ni administración que no le corresponden

#### Scenario: Empresa seleccionada y permisos acotados
- **WHEN** se elige una pestaña del inventario desde un módulo con empresa seleccionada o se buscan documentos con acceso de aprobación acotado
- **THEN** el inventario conserva la empresa de origen, los enlaces de impacto se mantienen intactos y Documentos conduce a las versiones autorizadas sin exponer el diseño de plantillas

#### Scenario: Gestión documental por registro
- **WHEN** un usuario tiene permiso para gestionar un documento concreto
- **THEN** puede localizar Documentos y Revisión documental sin que se ofrezca Plantillas ni se amplíe el alcance del permiso

#### Scenario: Interacción accesible
- **WHEN** se escribe en la cabecera y hay sugerencias
- **THEN** se pueden recorrer y abrir con teclado o puntero, cerrar con Escape o al salir y enviar desde el campo para consultar los registros sin elegir una sugerencia

#### Scenario: Solo hay secciones
- **WHEN** hay secciones coincidentes sin registros
- **THEN** se distinguen las secciones encontradas del resultado vacío de registros

### Requirement: Navegación en pantallas pequeñas
El sistema SHALL mantener los destinos, formularios y controles legibles con 320 píxeles de ancho.

#### Scenario: Acceso desde el teléfono
- **WHEN** se visitan Inicio, Inventario, Relaciones y eficacia y el buscador
- **THEN** las sugerencias y los campos caben dentro de la pantalla sin desplazamiento horizontal de la página y el menú permite ubicar la sección activa

#### Scenario: Pendientes en un teléfono
- **WHEN** el título de una tarea ocupa más de una línea
- **THEN** la flecha se mantiene a la derecha, junto al título y el plazo de esa tarea

#### Scenario: Menú completo en escritorio
- **WHEN** el oficial tiene abierta únicamente la sección con más destinos en una pantalla de 1280 × 720 o 1440 × 900
- **THEN** el primer enlace, el activo y el último quedan completamente visibles junto al acceso al perfil

### Requirement: Grupos independientes en la barra lateral
La navegación SHALL permitir varios grupos abiertos en escritorio y móvil, con un estado accesible independiente para cada botón.

#### Scenario: Cambiar de tarea y cerrar un grupo
- **WHEN** una persona despliega dos grupos y visita destinos de ambos y luego Resumen
- **THEN** ambos siguen abiertos y solo el enlace actual tiene la marca de página activa
- **AND** al cerrar un grupo con ratón o teclado, los demás conservan su estado y la lista se puede desplazar si hace falta

#### Scenario: Recuperar la selección
- **WHEN** la persona vuelve a abrir el menú móvil, restaura la barra desde el modo compacto o recarga la pestaña con almacenamiento disponible
- **THEN** se mantienen los grupos elegidos de su cuenta que siguen autorizados y al entrar en una página se abre el grupo de destino
- **AND** si el almacenamiento está bloqueado se puede seguir abriendo y cerrando grupos durante la navegación interna

### Requirement: Destino de revisión de accesos
El sistema SHALL abrir directamente la cuenta de la persona indicada por un aviso de revisión organizacional.

#### Scenario: Cuenta pendiente de revisión
- **WHEN** un oficial abre el aviso, incluso si fue generado con un enlace antiguo
- **THEN** se muestran los permisos de esa cuenta con el botón Registrar revisión y el aviso deja de ofrecer la acción al completar la revisión

### Requirement: Conservar el objetivo de la navegación
Las transiciones SHALL mantener el registro de origen y la pestaña elegida en el enlace.

#### Scenario: Hallazgo concreto
- **WHEN** se abre un hallazgo desde Búsqueda, favoritos o Resumen
- **THEN** se abre la auditoría autorizada y se enfoca el hallazgo específico aunque haya varios con el mismo nombre

#### Scenario: Retomar el mapa de impacto
- **WHEN** se seleccionan una empresa, un origen y una pestaña de Relaciones y eficacia
- **THEN** la URL conserva la pestaña y los identificadores al recargar, sin publicar el texto buscado ni resolver orígenes fuera del alcance

#### Scenario: Localizar una tarea por nombre
- **WHEN** se busca mapa de impacto, revisiones, lecciones, cuestionarios o correcciones con acceso al módulo
- **THEN** se ofrece la pestaña correspondiente y se mantiene la autorización del módulo de origen

### Requirement: Evidencia visual completa
La galería local de revisión SHALL incluir todas las secciones visibles del menú del oficial de pruebas, además del perfil y la búsqueda.

#### Scenario: Revisión de los destinos disponibles
- **WHEN** se genera la galería con datos de ejemplo
- **THEN** cada destino tiene una entrada con capturas de escritorio y móvil y la prueba detecta si se omite alguno
