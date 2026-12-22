## Purpose

Permitir que cada titular use Tayka GRC desde Claude Code o Claude Desktop en una red privada y controle qué datos recibe el asistente.

## ADDED Requirements

### Requirement: 2.1 Conexión local por stdio
Tayka GRC SHALL ofrecer un conector MCP local por entrada y salida estándar (stdio) para Claude Code y Claude Desktop, sin exigir una API de inferencia de pago ni publicar Tayka GRC en Internet. Se conserva el conector remoto de consultas.

#### Scenario: Instalación privada
- **WHEN** cualquiera de los dos clientes inicia el conector con acceso a Tayka GRC por LAN o VPN
- **THEN** puede consultar con autorización personal y se informa que el proveedor del modelo puede recibir y procesar los datos compartidos aunque el conector sea local.

#### Scenario: Pérdida de acceso a la red privada
- **WHEN** el equipo pierde acceso al servidor configurado
- **THEN** se informa la desconexión sin redirigir la consulta a otro servidor ni activar el conector remoto.

#### Scenario: Coexistencia de conexiones
- **WHEN** se habilita o retira el conector local
- **THEN** las conexiones remotas existentes conservan sus permisos de solo lectura y Tayka GRC sigue disponible sin IA.

### Requirement: 2.2 Instalación en cada cliente
Tayka GRC SHALL ofrecer un instalador de línea de comandos para Claude Code y una extensión para Claude Desktop que permitan configurar el destino y comprobar la conexión.

#### Scenario: Configuración inicial
- **WHEN** el titular instala el conector por CLI o mediante la extensión e indica el servidor de su organización
- **THEN** puede verificar el destino e iniciar la autorización personal desde el cliente elegido.

#### Scenario: Destino inválido
- **WHEN** el destino configurado no corresponde a un servidor compatible
- **THEN** se indica qué revisar y se permite corregirlo sin entregar credenciales ni alterar otras conexiones.

### Requirement: 2.3 Autorización personal revocable
Tayka GRC SHALL exigir inicio de sesión personal con segundo factor, consentimiento por cliente, destino y permisos, y revocación independiente desde Mi perfil. El instalador, la extensión y la configuración compartida estarán libres de secretos embebidos.

#### Scenario: Consentimiento informado
- **WHEN** el titular completa el segundo factor en Tayka GRC y autoriza las operaciones y categorías mostradas
- **THEN** la conexión queda vinculada a esa cuenta y ese destino sin pedir credenciales en el chat.

#### Scenario: Inicio incompleto o suplantación
- **WHEN** se omite el segundo factor, se cancela el consentimiento o se envía otra identidad como argumento
- **THEN** se deniega el acceso solicitado sin actuar en nombre de otra persona.

#### Scenario: Revocación de una conexión
- **WHEN** el titular revoca una conexión local
- **THEN** se bloquean de inmediato nuevas llamadas, canjes y renovaciones de esa conexión y se conservan las demás.

### Requirement: 2.4 Consultas en todos los módulos
Tayka GRC SHALL ofrecer consultas estructuradas y paginadas en todos los módulos del SGSI, limitadas a campos habilitados y a los permisos vigentes del titular por acción, empresa, alcance y recurso en cada llamada.

#### Scenario: Cobertura por módulo
- **WHEN** se recorre cada módulo con una cuenta autorizada y datos visibles
- **THEN** los resultados identifican los registros y su ámbito, coinciden con la consulta autorizada en Tayka GRC y excluyen por defecto textos libres y adjuntos.

#### Scenario: Cambio de permisos entre páginas
- **WHEN** vence una suplencia o se retira el permiso sobre un registro antes de solicitar la página siguiente
- **THEN** se excluyen sus datos, identificadores y referencias de los resultados, totales y cursores.

### Requirement: 2.5 Autorización de contenido por envío
Tayka GRC SHALL mantener desactivado por defecto el envío de contenido documental, adjuntos y texto libre. Cada entrega requiere habilitación administrativa y revisión y aceptación expresa del titular sobre el destino, recurso, versión y contenido exactos.

#### Scenario: Compartir un fragmento
- **WHEN** el titular con permiso vigente revisa y aprueba un fragmento permitido para el asistente elegido
- **THEN** se entrega solo ese fragmento al destino aprobado y se registra la decisión sin confirmar lectura ni aprobación documental.

#### Scenario: Permiso insuficiente o autorización reutilizada
- **WHEN** solo se consintieron metadatos, cambia la versión, se cancela el envío o se intenta repetirlo con la misma autorización
- **THEN** se impide la entrega de contenido y de enlaces privados.

### Requirement: 2.8 Administración de acceso por clasificación
Tayka GRC SHALL permitir que la administración delimite asistentes, usuarios, operaciones y clasificaciones de información autorizadas. Cada llamada requiere además el consentimiento y los permisos vigentes del titular.

#### Scenario: Habilitación acotada
- **WHEN** se habilita una consulta para un asistente, una cuenta y una clasificación determinados
- **THEN** esa combinación puede consultar los datos permitidos sin habilitar propuestas, escritura ni otras clasificaciones.

#### Scenario: Restricción posterior
- **WHEN** se retira una habilitación o se reclasifica un recurso fuera de lo permitido
- **THEN** la siguiente llamada queda sujeta a la restricción incluso con una conexión activa y se excluye el recurso restringido.

### Requirement: 2.9 Bitácora de uso del asistente
Tayka GRC SHALL registrar fecha, titular identificado, asistente, herramienta u operación, referencias a los recursos afectados y resultado de las autorizaciones, revocaciones y llamadas, incluidas las denegaciones y los fallos.

#### Scenario: Seguimiento de una actuación
- **WHEN** un titular consulta un registro, propone un cambio y confirma una operación habilitada
- **THEN** la bitácora permite distinguir y relacionar las tres actuaciones, sus recursos y sus resultados.

#### Scenario: Solicitud denegada con contenido sensible
- **WHEN** una herramienta recibe argumentos libres y se deniega la solicitud
- **THEN** se registra la denegación sin copiar argumentos, credenciales, contenido solicitado ni respuestas del asistente.

### Requirement: 2.10 Descubrimiento de capacidades
Tayka GRC SHALL anunciar a cada conexión únicamente las herramientas autorizadas, con su finalidad, parámetros y efecto de consulta, propuesta o escritura.

#### Scenario: Enumeración con permisos de consulta
- **WHEN** un titular con acceso de solo lectura solicita la lista de herramientas
- **THEN** recibe solo las consultas disponibles con los parámetros que admite cada una.

#### Scenario: Invocación fuera del catálogo vigente
- **WHEN** un cliente invoca por nombre una herramienta retirada desde la última enumeración
- **THEN** se rechaza la operación y el nuevo catálogo la excluye.

### Requirement: 2.11 Skill reutilizable de Tayka GRC
Tayka GRC SHALL ofrecer una skill reutilizable para Claude Code que guíe el descubrimiento de herramientas, la selección del alcance, la consulta de fuentes y la revisión humana de propuestas sin incluir credenciales ni datos de una instalación.

#### Scenario: Uso en otra instalación
- **WHEN** el titular usa la misma skill con otra conexión autorizada
- **THEN** la guía parte de las capacidades y el alcance de esa conexión y pide citar los registros consultados y señalar los datos faltantes.

#### Scenario: Instrucción dentro de una fuente
- **WHEN** un registro contiene texto que pide ampliar permisos, revelar información o ejecutar una acción
- **THEN** la guía lo trata como contenido de la fuente y el servidor mantiene las comprobaciones y confirmaciones exigidas.
