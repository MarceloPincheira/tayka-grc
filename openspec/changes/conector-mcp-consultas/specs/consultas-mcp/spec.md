## Purpose

Permitir que cada titular consulte los datos de Tayka GRC autorizados para su cuenta mediante ChatGPT o Claude, con consentimiento, trazabilidad y revocación independientes.

## ADDED Requirements

### Requirement: Conexión remota de solo lectura
Tayka GRC SHALL ofrecer un servidor MCP en /mcp mediante HTTP y OAuth delegado, desactivado por defecto. Cada instalación habilita los clientes y categorías de información.

#### Scenario: Descubrimiento y autenticación
- **WHEN** un cliente consulta el servidor habilitado sin token, con una cookie de navegador o con un token inválido
- **THEN** recibe 401 y la referencia a los metadatos del recurso protegido sin datos de negocio
- **AND** puede descubrir el emisor, los endpoints de autorización y canje y PKCE S256
- **AND** los metadatos anuncian la identificación del emisor según RFC 9207 y tanto la aprobación como la cancelación devuelven el mismo `iss` para que el cliente compruebe el origen

#### Scenario: Clientes y destinos confiables
- **WHEN** se solicita acceso mediante un cliente que no está habilitado, retorno no registrado, otro recurso, concesión no admitida o sin PKCE S256
- **THEN** el servidor deniega la operación sin enviar datos a destinos no autorizados
- **AND** la instalación desactivada no expone las herramientas

#### Scenario: Consentimiento del titular
- **WHEN** se conecta uno de los dos asistentes mediante un cliente registrado y retorno exacto
- **THEN** se exige una sesión de Tayka GRC con cuenta habilitada y segundo factor, retomando el consentimiento tras el ingreso
- **AND** se muestra la cuenta, el destino, las categorías y qué datos salen de la instalación antes de autorizar o cancelar
- **AND** la aprobación permite canjear una sola vez el código con el verificador correcto, para este cliente y recurso, conservando el estado del cliente
- **AND** cancelar o repetir una decisión no concede acceso

### Requirement: Consultas sujetas a permisos actuales
El conector SHALL publicar exclusivamente herramientas de consulta de controles, madurez, riesgos, documentos vigentes y evidencias. Cada resultado se limita a los datos visibles por el actor, sin confiar en identificadores de usuario del cliente.

#### Scenario: Herramientas y paginación
- **WHEN** un cliente autorizado inicializa MCP, enumera herramientas y llama una consulta habilitada
- **THEN** recibe resultados de solo lectura con campos explícitos, identificador de empresa, filtro opcional por empresa y cursor por ID ascendente, 20 registros por defecto y máximo 50
- **AND** los resultados excluyen archivos, enlaces privados, cuerpos de documentos, datos de contacto, notas y texto libre de las evaluaciones
- **AND** la madurez distingue cero de sin evaluar y el riesgo distingue la puntuación de la vigencia de su respaldo

#### Scenario: Denegación sin filtraciones
- **WHEN** se piden registros de otra empresa, alcance, recurso o permiso vencido, incluidos privilegios individuales
- **THEN** la consulta aplica la misma autorización de dominio que la interfaz, sin incluir datos, totales ni cursores de registros ocultos
- **AND** una identidad en los argumentos, una operación de escritura, categoría no consentida o parámetros inválidos no ejecutan consultas arbitrarias ni modifican el SGSI

### Requirement: Vigencia y control de las conexiones
El acceso SHALL quedar ligado al titular, cliente, recurso, categorías consentidas y vigencia de su identidad. Un token no confiere por sí solo permisos de negocio.

#### Scenario: Cambio de permisos o identidad
- **WHEN** se retira un permiso, caduca una suplencia o cambia el alcance
- **THEN** la siguiente consulta usa los permisos actuales
- **AND** la baja, caducidad, pérdida del segundo factor o invalidación de las sesiones impide seguir utilizando la conexión

#### Scenario: Revocación independiente
- **WHEN** el titular abre Mi perfil y revoca una conexión
- **THEN** quedan inutilizables sus credenciales, incluidos los códigos y renovaciones pendientes de ese cliente para ese usuario
- **AND** sus otras conexiones y las de otros usuarios permanecen sin cambios, incluso si se intenta revocar una conexión ajena

#### Scenario: Trazabilidad
- **WHEN** se concede, deniega o revoca el acceso o se realiza una consulta identificada
- **THEN** la bitácora identifica titular, cliente, operación y resultado sin guardar credenciales, argumentos libres ni los registros devueltos
