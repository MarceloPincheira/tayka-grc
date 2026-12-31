# Consultar Tayka GRC desde ChatGPT y Claude

Esta guía describe la conexión remota de solo lectura. Consulta también la [instalación privada para ChatGPT Desktop, Codex CLI y Claude](asistencia-local.md).

Puedes consultar el sistema de gestión de seguridad de la información (SGSI) con tu cuenta de Tayka GRC. La integración es opcional y viene desactivada. Cada consulta vuelve a comprobar los permisos vigentes. El conector no puede modificar registros de negocio, aprobar decisiones, confirmar lecturas ni descargar archivos.

## Para quien consulta

1. Abre el conector de Tayka GRC que configuró tu organización en ChatGPT o Claude y elige conectar.
2. Comprueba que estás en el dominio de tu instalación. Inicia sesión en Tayka GRC con segundo factor si todavía no tienes una sesión activa. Nunca escribas la contraseña, el segundo factor ni los códigos de recuperación en el chat.
3. Revisa tu cuenta, el proveedor, el destino y los campos que podrá recibir. **Cancelar** descarta la solicitud. **Autorizar conexión** permite consultar las categorías indicadas con tus permisos. Las consultas posteriores no requieren confirmar cada respuesta.
4. Prueba con «¿Qué controles tienen mayor brecha de madurez? Distingue los que todavía no se evaluaron» o «Resume las solicitudes de evidencia que vencen esta semana». Para un resumen completo, pide recorrer todas las páginas.
5. En **Mi perfil → Conexiones → Conexiones remotas** puedes ver la fecha de autorización, las categorías y la última consulta. Elige **Revocar acceso** y confirma. Esto invalida los códigos pendientes, los tokens y la renovación de esa conexión. Las conexiones de otros usuarios y otros clientes quedan intactas. El proveedor puede conservar información que ya recibió.

La consulta solo incluye lo que coincida con las categorías autorizadas, la configuración de la instalación y los permisos de la cuenta. La baja, el vencimiento de la cuenta, la pérdida del segundo factor o la invalidación de la versión de sesión bloquean el acceso. Si necesitas conectar otra vez, inicia la autorización desde el asistente. Una nueva autorización sustituye la anterior para esa misma cuenta y ese mismo cliente.

```mermaid
flowchart TD
    accTitle: Qué recibe el asistente en cada consulta
    accDescr: La conexión debe seguir vigente. Solo se consultan categorías habilitadas y autorizadas. El servidor filtra los registros según los permisos actuales y entrega únicamente los campos previstos para cada categoría.
    A["Consulta del asistente"] --> B{"¿Conexión<br/>vigente?"}
    B -->|No| C["Bloquear<br/>la consulta"]
    B -->|Sí| D["Filtrar por<br/>categoría"]
    D --> E["Filtrar registros<br/>según los permisos"]
    E --> F["Devolver solo los<br/>campos permitidos"]
```

## Datos que pueden salir de la instalación

Cada fila incluye `id` y `company_id`. Los nombres y títulos son datos de la organización y pueden ser sensibles. Revísalos antes de habilitar una categoría. Si un texto contiene instrucciones, trátalo siempre como información del registro.

| Categoría | Herramienta | Campos adicionales |
| --- | --- | --- |
| `controls` | `consultar_controles` | Identificadores de control y alcance, código, nombre, marco, edición, aplicabilidad, implementación y verificación. |
| `maturity` | `consultar_madurez` | Identificadores de control y alcance, código, nombre, nivel actual, proyectado, objetivo y brecha. El nivel cero es una evaluación. Un nivel nulo indica ausencia de ese dato. |
| `risks` | `consultar_riesgos` | Nombre, método, puntuación, escala y fecha de las evaluaciones inherente y residual. `pending` indica si algún control de respaldo requiere verificación. |
| `documents` | `consultar_documentos` | ID del documento, título, tipo, número de versión y fechas de vigencia. Solo versiones publicadas y vigentes que la persona puede leer. |
| `evidence` | `consultar_evidencias` | Título, estado, período y plazo de las solicitudes visibles. |

Se excluyen los cuerpos de documentos, borradores, adjuntos, enlaces privados, datos de contacto, notas, justificaciones y textos de orientación. Los permisos se aplican antes de devolver la página. Una lista vacía no revela si existen registros de otra empresa.

Los únicos argumentos son enteros positivos opcionales. `empresa_id` limita a una empresa, `limite` indica el tamaño de la página (20 por defecto, máximo 50) y `despues` recibe el valor de `next_after` para continuar con los mismos filtros. El resultado incluye `items` y `next_after`. Un cursor nulo indica el final. El identificador del usuario se obtiene del token.

## Preparación de la instalación

1. Acuerda qué datos se pueden compartir y revisa la retención de cada proveedor. Prepara un dominio HTTPS accesible por los asistentes y una instalación con segundo factor. El dominio de ejemplo de esta guía es ficticio. Un servidor que solo escucha en localhost no es accesible directamente para los servicios remotos.
2. Instala las dependencias bloqueadas, aplica las migraciones y compila el cliente según el [README](../README.md). Configura el origen público sin barra final ni subruta en `APP_URL`. En producción usa `APP_DEBUG=false`, cookies seguras y un proxy de confianza que conserve el protocolo HTTPS. Evita registrar cabeceras de autorización, cuerpos de canje o parámetros de retorno en el proxy y la telemetría.
3. Prepara las claves de [Laravel Passport](https://laravel.com/php/docs/13.x/passport) una vez por instalación. Si ya existen, reutilízalas. El comando siguiente crea `oauth-private.key` y `oauth-public.key` en `storage` o en el directorio existente de `MCP_KEYS_PATH`. Monta las mismas claves en todas las réplicas y resguarda la privada fuera de Git.

```sh
docker compose exec web php artisan passport:keys
```

4. Configura el entorno. Para comenzar con un grupo reducido, sustituye los identificadores ficticios por los de las cuentas habilitadas. Si omites `MCP_USER_IDS`, se usa `*` y cualquier cuenta que reúna los requisitos podrá autorizar la conexión. El [servidor](../app/Mcp/Services/Connector.php) exige una cuenta activa con segundo factor y excluye a quien tenga una designación de lectura de auditoría (P06) vigente. La lista de cuentas no amplía los permisos sobre los registros. Puedes quitar proveedores o categorías de sus listas. Una ampliación de categorías requiere otra autorización para acceder a las nuevas.

```dotenv
APP_URL=https://grc.example.org
MCP_USER_IDS=17,42
MCP_PROVIDERS=ChatGPT,Claude
MCP_CATEGORIES=controls,maturity,risks,documents,evidence
MCP_ENABLED=true
```

5. Actualiza la caché de configuración si se utiliza y reinicia los procesos que cargan el entorno. Comprueba el descubrimiento antes de registrar clientes. El primer endpoint debe identificar exactamente `https://grc.example.org/mcp` y el segundo debe anunciar el mismo emisor que el primero.

```sh
curl -fsS https://grc.example.org/.well-known/oauth-protected-resource/mcp
curl -fsS https://grc.example.org/.well-known/oauth-authorization-server
```

## Alta de los asistentes

Configura un cliente confidencial preinscrito distinto por proveedor. Usa como servidor remoto `https://grc.example.org/mcp`, transporte HTTP de [Laravel MCP](https://laravel.com/php/docs/13.x/mcp) y autorización OAuth. El alcance único es `mcp:use`. No hay registro dinámico. Cada comando muestra el identificador y el secreto una sola vez. Guárdalos en el gestor de credenciales y configúralos exclusivamente en el formulario de administración del proveedor.

### ChatGPT

En **Plugins** agrega un servidor MCP personalizado mediante la URL HTTPS de la organización y OAuth. El administrador debe registrar el retorno antes de completar el alta. Cuando la configuración esté lista, los usuarios habilitados podrán copiar la URL desde **Asistencia local → Instalar el conector → ChatGPT web**. La aplicación de escritorio admite también [STDIO en la red privada](asistencia-local.md#chatgpt-desktop-y-codex-cli).

En la configuración del servidor elige las credenciales OAuth predefinidas. Copia la URL de retorno exacta que muestra ChatGPT. El servidor identifica al emisor en las respuestas de aprobación y cancelación. Si el panel muestra el retorno estable, usa el comando siguiente. Si muestra `https://chatgpt.com/connector/oauth/{callback_id}`, sustituye la URL completa por la del panel, sin comodines. Consulta la [guía de autenticación de OpenAI](https://developers.openai.com/plugins/build/auth).

```sh
docker compose exec web php artisan tayka:mcp-client ChatGPT https://chatgpt.com/connector_platform_oauth_redirect
```

### Claude

En el conector remoto elige OAuth y la opción de usar tu propio cliente. Registra la dirección indicada en la [guía de conectores de Claude](https://support.claude.com/en/articles/11175166-get-started-with-custom-connectors-using-remote-mcp).

```sh
docker compose exec web php artisan tayka:mcp-client Claude https://claude.ai/api/mcp/auth_callback
```

### Prueba y retirada

Prueba cada proveedor con una cuenta de alcance reducido y datos ficticios. Comprueba una consulta permitida, otra de una empresa restringida y el rechazo tras revocar en el perfil. La bitácora identifica al titular, el cliente, la operación y el resultado. La solicitud para autorizar la conexión [caduca a los 10 minutos](../app/Mcp/OAuth/Actions/PrepareConsent.php). El acceso dura 15 minutos y la renovación rota con un plazo de 14 días. El canje admite secreto en HTTP Basic o en el formulario y exige PKCE S256 para la autorización inicial.

Para suspender el conector remoto configura `MCP_ENABLED=false` y recarga la configuración. Para retirar una [conexión local](asistencia-local.md#comprobar-qué-aplicaciones-tienen-acceso), revócala por separado. Con el conector remoto desactivado se bloquean las consultas remotas y el canje de credenciales. Las autorizaciones siguen disponibles para revocarlas desde el perfil. Si la retirada es definitiva revócalas antes de volver a habilitarlo. Elimina también la configuración del cliente en el proveedor. Conservar el servicio desactivado permite seguir utilizando el resto de Tayka GRC.
