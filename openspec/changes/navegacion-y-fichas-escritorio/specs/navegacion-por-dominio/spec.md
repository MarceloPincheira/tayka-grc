## ADDED Requirements

### Requirement: Destinos según tarea y permisos
El sistema SHALL ofrecer Resumen, Bandeja, Acciones y Comunicaciones como accesos frecuentes, Excel como utilidad y grupos desplegables Cumplimiento, Activos y riesgos, Terceros, Organización y Gobierno. Cada destino SHALL depender de los permisos del actor. Se omiten grupos vacíos y se mantiene disponible el acceso personal.

#### Scenario: Gestión del grupo
- **WHEN** un oficial abre Organización
- **THEN** encuentra Personas y cuentas, Empresas, Áreas y cargos, Asignaciones, Responsabilidades y Accesos, con RACI y pendientes bajo Responsabilidades
- **AND** puede partir de una vacante, asignar titular con cargo y empresa ya seleccionados cuando proceda y volver al contexto de origen sin otra búsqueda

#### Scenario: Lectura y administración restringidas
- **WHEN** un usuario sin administración consulta la barra
- **THEN** conserva Mis accesos, Bandeja y Biblioteca sin recibir enlaces funcionales de gestión ni datos adicionales
- **AND** el servidor sigue denegando operaciones fuera de su autorización

#### Scenario: Recorridos de cumplimiento y gobierno
- **WHEN** el actor tiene habilitados los módulos
- **THEN** Cumplimiento reúne Controles, Evidencias, Biblioteca y Auditorías y Gobierno reúne Comité, Indicadores y Bitácora
- **AND** Biblioteca prioriza lecturas y documentos, Evidencias prioriza solicitudes, programaciones y reglas, e Indicadores abre directamente su contenido

#### Scenario: Separación de inventario y terceros
- **WHEN** el actor gestiona inventario y debida diligencia
- **THEN** encuentra activos, servicios, procesos y dependencias en Inventario junto a Riesgos e Incidentes
- **AND** encuentra proveedores, clientes, contratos, integraciones y debida diligencia bajo Terceros con acceso a las rutas existentes

### Requirement: Orientación y retorno
La navegación SHALL mantener la ubicación al entrar por URL o cambiar de tarea. Se conserva la barra contraíble, la navegación por teclado y el menú de pantallas pequeñas.

#### Scenario: Enlace específico
- **WHEN** el actor entra por un enlace de pestaña o consulta y recarga
- **THEN** la barra identifica el destino activo dentro de su grupo, permite desplegar otro y mantiene accesibles los destinos en modo compacto

#### Scenario: Barra compacta en escritorio con desplazamiento
- **WHEN** el usuario contrae el menú y hay más destinos de los que caben en pantalla
- **THEN** los iconos quedan en el mismo eje que el logotipo y el perfil, incluso con una barra de desplazamiento permanente
- **AND** el desplazamiento se integra en el fondo oscuro, conserva el acceso por rueda y teclado hasta el último destino y muestra su nombre al enfocar
- **AND** a 1920 px la vista de Resumen conserva el margen interior de 32 px junto a la barra compacta y aprovecha el ancho liberado

#### Scenario: Etiqueta de destino tras desplazar el menú
- **WHEN** se desplaza la barra compacta y se apunta o se da foco con teclado a un destino
- **THEN** su nombre se muestra a la derecha de la barra, centrado verticalmente en el icono visible
- **AND** la etiqueta sigue al destino al desplazar o redimensionar el menú y desaparece si el destino sale de la zona visible

#### Scenario: Filtro aplicado
- **WHEN** se cierra la ficha superpuesta de un registro filtrado
- **THEN** se conserva la lista y su filtro, con retorno al disparador cuando está presente

#### Scenario: Atajos contextuales
- **WHEN** un oficial revisa una responsabilidad pendiente de acción, riesgo, solicitud de evidencia o inventario con identificador propio
- **THEN** puede abrir el registro de origen sin buscar el número y sin reutilizar el identificador de otra entidad
- **AND** desde un proveedor o cliente puede consultar sus contratos o integraciones y comenzar un alta con el tercero preseleccionado

#### Scenario: Búsqueda de funciones
- **WHEN** se busca un destino o término de trabajo como RACI, vacantes, cargos, contraseña o avisos
- **THEN** se ofrecen enlaces directos a las tareas habilitadas, separados de los resultados de registros
- **AND** entrar por el enlace de seguridad personal muestra la pestaña adecuada sin iniciar el cambio de credenciales
