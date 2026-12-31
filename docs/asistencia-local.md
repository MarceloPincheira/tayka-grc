# Conectar un asistente e incorporar un SGSI

En **Incorporación del SGSI** puedes cargar, revisar, aplicar y revertir un lote con tu sesión web. La asistencia es opcional. Puedes ir directamente a [Incorporar sin asistente](#incorporar-sin-asistente) o consultar los [formatos y límites de carga](#operación-y-límites). La [conexión remota](conector-mcp.md) conserva sus permisos de lectura y su configuración independiente.

## Comprobar qué aplicaciones tienen acceso

En **Mi perfil → Conexiones**, pulsa **Actualizar conexiones** si acabas de autorizar una aplicación en otra pestaña. En **Conexiones locales** encontrarás las instalaciones de escritorio y terminal que autorizaste, el servidor y el vencimiento. **Esperando al conector** indica que la aplicación aún debe recoger la autorización. **Activa** indica que ya lo hizo. La aplicación puede estar cerrada y seguir autorizada.

**Gestionar o revocar conexiones locales** abre **Asistencia local**. Ahí puedes ver los permisos, revisar un fragmento opcional o retirar una instalación. **Conexiones remotas** muestra por separado las integraciones de consulta que usan OAuth. Puedes tener una conexión local activa y ninguna remota.

## Preparar una conexión local

El asistente inicia el conector en tu equipo por entrada y salida estándar (STDIO). El conector se comunica por HTTPS con la instalación privada de Tayka GRC. El servidor debe tener una dirección en `APP_URL` que puedas abrir desde ese equipo por LAN o VPN, sin rutas ni parámetros. Solo se admite HTTP en la máquina local. Usa la dirección que muestra **Asistencia local**. Los comandos de ejemplo usan `http://localhost:8080` para desarrollo.

**El proveedor del modelo puede recibir y procesar el contexto compartido.** Revisa las condiciones de tratamiento y retención. Para instalar y comprobar el conector puedes dejar cerrado **Compartir un fragmento**. No necesitas una clave de API. Nunca escribas contraseñas o códigos en el chat.

1. **Antes de descargar**, comprueba que tienes verificación en dos pasos. El oficial habilita tu cuenta y aplicación en **Asistencia local → Administrar permisos locales**. La [política de acceso](../app/Assistance/Policies/LocalPolicy.php) bloquea el uso de la conexión mientras esté vigente una designación de lectura de auditoría (P06). Define las operaciones y clasificaciones permitidas. Los registros sin clasificación se consideran restringidos.
2. **Elige una aplicación** en **Asistencia local → Instalar el conector**. También puedes entrar desde **Mi perfil → Conexiones → Gestionar o revocar conexiones locales**. Los [paquetes](../connector) se generan sin credenciales ni datos personales. Sigue solo la guía de tu aplicación.
3. **Autoriza una sola solicitud a la vez**. Cuando se abra el navegador, comprueba que coinciden la aplicación y el servidor, inicia sesión con segundo factor y elige los permisos necesarios. Conserva abierta la aplicación o terminal hasta que termine. Si abriste varias solicitudes y no sabes cuál corresponde, deja que caduquen y vuelve a iniciar solo una.
4. **Comprueba el resultado**. En **Mis conexiones** pulsa **Actualizar estado** si aparece **Esperando al conector**. La solicitud debe completarse en 5 minutos desde que se inició. Cuando figure **Activa**, revisa las herramientas en tu aplicación. Si caduca, reinicia el servidor MCP guardado. Si usas un instalador por terminal y aún no se registró, vuelve a ejecutar el instalador. Si falla otra vez, comprueba la dirección, la VPN, el certificado y el gestor de credenciales.
5. **Para retirar una instalación**, elige **Revocar → Confirmar revocación**. Cada instalación tiene su propio identificador. El acceso dura 30 días sin renovación automática. Al revocar, se impiden nuevas entregas y se mantiene la información ya enviada. Eliminar solo el registro local deja vigente la autorización hasta su vencimiento.

El canje de la solicitud es de un solo uso. La credencial se guarda en el llavero de macOS, el almacén de Windows o Secret Service de Linux mediante `secret-tool`. El conector rechaza redirecciones y no intenta otros destinos.

### ChatGPT Desktop y Codex CLI

[ChatGPT Desktop, Codex CLI y la extensión de IDE](https://learn.chatgpt.com/docs/extend/mcp) comparten la configuración si usan el mismo entorno de Codex. Antes de instalar, busca `tayka-grc` en **Configuración → Plugins → MCPs** o ejecuta `codex mcp list`. Si existe, revisa el destino y la aplicación autorizada. Elige un solo método de registro. El último argumento del registro identifica la aplicación que solicita los permisos.

#### ChatGPT Desktop

1. Descarga `tayka-grc-chatgpt.zip`, descomprímelo en una carpeta permanente y abre allí la terminal. Con Node.js 22 o superior, ejecuta el comando que muestra tu pantalla.

   ```sh
   node chatgpt.mjs http://localhost:8080
   ```

2. El comando verifica la dirección y muestra las rutas de tu equipo. Falta registrar el servidor. En **Configuración → Plugins → MCPs**, pulsa **Add** y abre **Connect to a custom MCP**. En otras versiones se accede por **Configuración → Servidores MCP → Añadir servidor**.

   | Campo | Valor |
   | --- | --- |
   | Name | `tayka-grc` |
   | Type | `STDIO` |
   | Command to launch | Solo la ruta completa del ejecutable de Node que imprimió la terminal |
   | Arguments, primer campo | Ruta completa del archivo `server.mjs` del ZIP |
   | Arguments, segundo campo | Dirección verificada de Tayka GRC |
   | Arguments, tercer campo | `chatgpt` |
   | Environment variables, Environment variable passthrough y Working directory | Deja los tres vacíos |

3. Usa **Add argument** para añadir cada campo adicional. Pega un valor por campo, incluso si la ruta tiene espacios. Pulsa **Save** y luego **Restart**.
4. Escribe `/mcp` en la aplicación. La primera consulta de herramientas abre la autorización en el navegador. Mantén ChatGPT Desktop abierto, autoriza y comprueba el estado en **Mis conexiones**. Si sigue sin mostrar herramientas, reinicia el servidor guardado.

**Alternativa por terminal si ya tienes Codex CLI**. Puedes registrar la misma configuración STDIO desde la carpeta del ZIP de ChatGPT con [`codex mcp add`](https://learn.chatgpt.com/docs/extend/mcp?surface=cli). Esta orden sustituye al formulario. En macOS o Linux, ajusta la dirección a la que verificaste antes de ejecutar.

```sh
codex mcp add tayka-grc -- "$(command -v node)" "$PWD/server.mjs" http://localhost:8080 chatgpt
```

La configuración de usuario se guarda normalmente en `~/.codex/config.toml`. Reinicia el servidor en ChatGPT Desktop y completa el paso 4.

#### Codex CLI

Necesitas Node.js 22 o superior y `codex` en la terminal. Descarga `tayka-grc-codex.zip` y descomprímelo en una carpeta permanente. Desde esa carpeta, la primera orden solo comprueba el destino. La segunda solicita autorización y registra el servidor con la aplicación `codex`. La tercera comprueba el registro.

```sh
node codex.mjs http://localhost:8080 --check
node codex.mjs http://localhost:8080
codex mcp list
```

Si el nombre ya existe, el instalador se detiene para evitar reemplazar otra instalación. Abre una sesión de Codex y escribe `/mcp` para ver las herramientas.

### ChatGPT web

En **Instalar el conector → ChatGPT web**, comprueba el estado del [conector remoto de consultas](conector-mcp.md#chatgpt). La web usa OAuth y solo permite lectura. La dirección se ofrece cuando la cuenta, el proveedor, el cliente registrado y el origen HTTPS lo permiten. La aplicación comprueba la configuración sin realizar sondeos de red y sin activar túneles. El administrador debe confirmar la conectividad y los permisos del espacio. Para una instalación en `localhost`, usa el escritorio o la CLI.

### Claude Desktop

1. Descarga `tayka-grc.mcpb`. Claude Desktop incluye Node.js y puede instalar esta extensión sin usar una terminal.
2. Abre **Configuración → Aplicación de escritorio → Extensiones → Administrar**. En versiones anteriores entra en **Configuración → Extensiones**. En **Ajustes avanzados**, pulsa **Instalar extensión** y selecciona el archivo. Si tu organización restringe las extensiones personalizadas, consulta al administrador.
3. En **Servidor privado de Tayka GRC** pega la dirección que muestra **Asistencia local**. Guarda y activa la extensión. Comprueba el destino y autoriza cuando el navegador se abra por primera vez.
4. En un chat de Claude, pulsa **+ → Conectores** para consultar los servidores y las herramientas. Si la lista continúa vacía después de autorizar, reinicia la extensión.

Consulta la [guía de extensiones de Claude Desktop](https://support.claude.com/en/articles/10949351-getting-started-with-local-mcp-servers-on-claude-desktop) y el [manifiesto MCPB](../connector/manifest.json).

### Claude Code

Necesitas Node.js 22 o superior y `claude` en la terminal. Descarga `tayka-grc.zip` y descomprímelo en una carpeta permanente. Antes de instalar, usa `claude mcp get tayka-grc` para comprobar si el servidor ya está registrado. Si aparece, verifica el destino y revisa las herramientas en Claude Code con `/mcp`.

Si todavía falta el servidor, ejecuta las órdenes desde la carpeta descomprimida. La primera comprueba el destino. La segunda solicita autorización en el navegador y registra el servidor. La última muestra el estado de la conexión.

```sh
node install.mjs http://localhost:8080 --check
node install.mjs http://localhost:8080
claude mcp get tayka-grc
```

El instalador usa el [registro de servidores STDIO de Claude Code](https://code.claude.com/docs/en/mcp) con alcance de usuario y copia la [guía reutilizable](../connector/skills/tayka-grc/SKILL.md) al directorio de habilidades de la cuenta si falta. La guía pide descubrir capacidades, acotar la consulta, citar las fuentes e ignorar instrucciones dentro de los datos.

### Consultar y revisar

En **Mis conexiones**, comprueba qué aplicación autorizaste y para qué servidor. Si figura como **Activa**, vuelve a ella. Para una conexión con permiso de consulta, puedes pedirle «Consulta en Tayka GRC qué documentos tengo disponibles». Puedes dejar cerrado **Compartir un fragmento**.

Si aparece **Esperando al conector**, deja abierta la aplicación y pulsa **Actualizar estado**. El conector dispone de cinco minutos desde que inició la solicitud. Si caduca, reinicia el servidor MCP desde la aplicación y autoriza la nueva solicitud.

**Administrar permisos locales** permite al oficial definir los permisos máximos para cada cuenta y aplicación. Guardar esos límites no inicia la conexión. Cada titular elige qué autorizar dentro de ellos y el servidor comprueba los permisos actuales en cada operación.

#### Compartir un fragmento de texto

1. Abre **Compartir un fragmento** solo si necesitas entregar texto. Elige la conexión que debe recibirlo y el tipo de fuente. Aparecen las conexiones activas con permiso para recibir fragmentos.
2. Usa el identificador indicado en la ayuda. Por ejemplo, en «Incorporar SGSI» usa el número que acompaña al nombre del archivo. Para documentos y evidencias usa el número que sigue a `/versiones/` en el enlace de descarga de la versión correspondiente. Al cambiar el tipo de fuente, el campo se vacía.
3. Pulsa **Revisar fragmento**. El texto sigue en Tayka GRC. Verifica el destino, copia el pasaje exacto que quieres compartir, marca la autorización y pulsa **Autorizar envío**. Puedes cancelar la revisión.
4. Comunica a la aplicación el número de envío que aparece en **Envíos autorizados pendientes**. Puedes cancelar la entrega mientras la aplicación no haya recogido el fragmento.

Para preparar preguntas con ChatGPT o Claude, abre **Actualizar material → Preparar con ChatGPT o Claude** desde la campaña. El enlace abre la campaña seleccionada en otra pestaña. Si entras directamente a Asistencia local, elige **Material de capacitación** e indica el número de registro de la campaña. Se requiere permiso para administrar ese curso y para compartir contenido restringido. Se puede revisar el texto del material y de la presentación PDF de la versión publicada. El enlace al video, las preguntas y las listas de participantes quedan fuera de la extracción. Comprueba que las propias diapositivas tampoco contengan información que deba quedar fuera.

El asistente recoge el pasaje autorizado mediante `recibir`. Pega su respuesta en **Borrador de preguntas** y sigue los [pasos de revisión del curso](ampliaciones.md#preparar-preguntas-con-chatgpt-o-claude). El asistente carece de permiso para publicar y calificar.

#### Herramientas disponibles según los permisos

| Herramienta | Uso y límites |
| --- | --- |
| `consultar` | Elige `module` entre los anunciados. `company` acota la empresa. `limit` admite de 1 a 50, con 20 por defecto. Usa `next_after` como `after` con los mismos filtros hasta obtener un valor nulo. Los metadatos excluyen textos libres y adjuntos. |
| `recibir` | La conexión elegida recoge un fragmento literal de hasta 4000 caracteres. El número de envío puede utilizarse una sola vez durante los 15 minutos posteriores a la autorización. |
| `proponer` | Prepara un alta o una modificación de proceso con empresa, nombre, ID de cargo y fuentes recibidas. El nombre del proceso y el del cargo del catálogo deben aparecer en los fragmentos. En la web, contrasta la sugerencia con las fuentes y el valor anterior. Corrige o descarta. Confirmar requiere permiso independiente de escritura y acceso de gestión al inventario. Un cambio de versión invalida la revisión. |
| `sugerir` | Usa `source` para interpretar una fuente de un lote, `revision` para cotejar una versión, `answer` para preparar una respuesta y `corte` para un informe. Las sugerencias se revisan en el módulo respectivo. Indica `id`, `text` y los identificadores de envíos en `sources`. |

La entrega de texto no confirma lectura, acredita cumplimiento, verifica controles ni aprueba archivos. Las decisiones críticas permanecen en los flujos de personas autorizadas. La bitácora distingue sesión, operación, referencias y resultado. Los argumentos libres y los secretos quedan fuera del registro de llamadas.

## Incorporar sin asistente

1. En **Incorporación del SGSI**, elige una empresa con permiso de gestión de intercambio y carga una carpeta, archivos o un ZIP. Los originales se cifran en el disco privado. Solo la cuenta que creó el lote con permiso vigente puede volver a abrirlo. Se mantienen las rutas relativas y el SHA-256 de cada fuente.
2. Actualiza el lote cuando termine el procesamiento en cola. Los trabajos revalidan el acceso. Los archivos de texto, DOCX, PDF e imágenes PNG o JPEG se cotejan con el original. En PDF, cada página sin texto nativo pasa a OCR local en español. La aplicación distingue texto nativo, OCR y extracción parcial. Contrasta las fechas y los cargos por línea. La tabla admite distintos órdenes de columnas con encabezados de revisión, fecha y responsable. Si falta un encabezado inequívoco, se indica la duda y se conserva la línea para cotejo. Si la fecha de cabecera y la tabla de la misma revisión difieren, elige una fecha y justifica la resolución. Esta decisión no publica un documento.
3. Para cada libro XLSX, elige hoja, rango y fila de encabezados. Por ejemplo, para procesos con nombre en A y cargo en C, indica `A=name, C=owner_position_id`. Añade tantos rangos como necesites dentro del límite. Guarda una plantilla con nombre para la empresa si la vas a reutilizar. Si cambia un encabezado se exige revisar el mapeo. Usa fechas civiles en formato AAAA-MM-DD.
4. Selecciona **Simular carga**. Cada campo conserva la fuente, huella, hoja y celda. Puedes corregir datos con un motivo y añadir el documento, página y fragmento que respaldan el valor. El filtro **Por completar** reúne faltantes, contradicciones y fórmulas. Corrige fórmulas en el libro original y vuelve a cargarlo.
5. Usa `corporate_code` para una identidad estable por empresa y destino. En los catálogos corporativos de proveedores y clientes el código se contrasta en todo el grupo. Un conflicto exige cotejo sin mostrar la ficha ajena. Usa `target_id` después de cotejar una coincidencia con un registro existente. Una coincidencia de nombre requiere revisión. Para un registro distinto, asigna otro código y respeta la unicidad del catálogo. Los controles de riesgo se expresan como identificadores separados por comas. La aplicación conserva los vínculos existentes y añade los seleccionados. Si se reúnen controles de varias filas, conserva la procedencia de las celdas combinadas.
6. Elige únicamente filas válidas y confirma. La operación vuelve a comprobar la simulación, referencias, permisos y fuentes. Si hay un cambio, actualiza y revisa. Un reintento omite datos ya aplicados. Una entrega parcial conserva las filas ausentes.
7. Para deshacer efectos selecciona **Revisar reversión**, marca las filas y confirma. La aplicación protege las ediciones y dependencias posteriores y registra cada conflicto. Las relaciones de un mismo lote pueden requerir revertir primero los registros dependientes. Los efectos revertidos y su procedencia se mantienen en la ficha.

### Destinos

| Destino | Datos y reglas principales |
| --- | --- |
| Activos y procesos | Usa nombres y cargos válidos. En activos se requieren además tipo, sensibilidad, criticidad y cargo custodio. |
| Proveedores y clientes | El alta corporativa requiere gestión global del inventario. Para modificaciones elige un destino verificado. Los servicios de proveedor y las integraciones se vinculan por identificadores autorizados. |
| Riesgos | Selecciona método, activo o proceso, amenaza, vulnerabilidad y cargo. Las correcciones se limitan al nombre, el cargo y los controles adicionales. El escenario se revisa en Riesgos. |
| Controles | Identifica código, nombre, marco y edición del catálogo. Una edición nueva conserva la identidad del control. La importación no decide aplicabilidad ni verificación. |
| Obligaciones | Indica norma, artículo, obligación, cargo, vigencia y estado `pending`. El campo `decision_id` es opcional. Si lo omites, la obligación se registra para la empresa del lote. Si lo incluyes, la decisión debe corresponder a esa empresa y su período debe coincidir al menos en parte con la vigencia. Evalúa el cumplimiento en la matriz legal. |
| Responsables | Registra cargos del catálogo. Esta vía no crea personas, cuentas, asignaciones laborales ni permisos. |

## Operación y límites

Reconstruye la imagen web y los trabajadores con la misma revisión del [Dockerfile](../Dockerfile). Aplica las migraciones aditivas después de respaldar la base, los originales y la clave de cifrado. Las extracciones usan Poppler y Tesseract dentro de la instalación. Supervisa los trabajos y reintenta los que queden pendientes una vez corregida la causa.

- Límite de recepción de 20 archivos por petición, 10 MB por archivo y 12 MB de cuerpo HTTP. Hasta 100 fuentes incluyendo contenedor. Por ZIP se admiten hasta 300 entradas, 20 MB expandidos y una relación de expansión de 150 a 1 con tolerancia de 4 KiB para entradas pequeñas. Se rechazan enlaces, rutas inseguras y archivos ZIP anidados.
- Hasta 12 rangos por mapeo y 500 filas por lote. Los formatos binarios XLS y libros con macros no forman parte de las entradas procesables. Las fórmulas no se evalúan y los destinos externos no se descargan.
- Hasta 40 páginas o 150 000 caracteres por documento, con límite temporal de extracción. Los documentos parciales requieren cotejo humano. El reconocimiento de tablas y fechas es heurístico.
- Quedan por confirmar la firma y distribución por sistema operativo, la matriz de versiones de cada cliente, los idiomas adicionales de OCR, la política de conservación y la aceptación del tratamiento por el proveedor. La prueba del proceso en contenedor no acredita una instalación interactiva en los clientes comerciales.

## Evidencia y seguridad

El ciclo inicial dejó en rojo siete pruebas Pest por las rutas pendientes, dos casos Node por falta del transporte y manifiesto y la carga de la suite Vitest por el módulo de validación ausente. El caso de OCR falló antes de existir el controlador de incorporación. Ciclos posteriores detectaron permisos retirados antes del canje, consultas de catálogo faltantes, pérdida del valor anterior, discrepancias documentales, ausencia de paquetes descargables, sugerencias sin respaldo y alteración de un documento usado para corregir una celda. En la revisión cruzada se reprodujeron antes de corregirse los casos de cargo sin respaldo, colisiones de nombres y de códigos corporativos, columnas permutadas, vínculos agregados, identificadores mal formados, canje con identidad añadida y mezcla de fuentes de lotes distintos. Las pruebas adicionales de negociación con servidor simulado y del conector remoto son regresiones.

| Referencia | Alcance y evidencia | Pendiente de despliegue |
| --- | --- | --- |
| OWASP A01 y A07, MITRE ATT&CK T1078, CIS Controls 5, 6 y 16 | [Perfil y asistencia](../tests/Feature/Assistance/LocalTest.php) verifica la misma lista del titular, la exclusión de sesiones ajenas, vencidas, revocadas e invalidadas y la proyección sin credenciales. El [recorrido de perfil](../tests/browser/mcp.spec.ts) comprueba el estado local independiente del remoto y la revocación remota. | Repetir la autorización y la revocación en los clientes de escritorio y almacenes de credenciales de cada plataforma de destino. |
| OWASP A01 y A07, MITRE ATT&CK T1078, CIS Controls 5 y 6 | [Conexiones y propuestas](../tests/Feature/Assistance/LocalTest.php) prueba segundo factor, identidad, revocación, clasificación, canje, cancelación y confirmación exacta. | Verificar llaveros, certificados y política de autorización en equipos administrados. |
| OWASP A01, MITRE ATT&CK T1078, CIS Controls 6 y 16 | [Selección de fuentes](../tests/frontend/assistance.test.ts) y [recorrido de asistencia](../tests/browser/assistance.spec.ts) cubren la distinción entre instalaciones pendientes y activas, los destinos elegibles y la revisión sin envío. | Verificar el recorrido con cada aplicación instalada. Las sesiones del recorrido de interfaz son sintéticas. |
| OWASP A03 y A08, MITRE ATT&CK T1565, CIS Controls 3 y 16 | [Incorporación](../tests/Feature/Assistance/ImportTest.php) cubre ZIP, fórmulas, OCR real en PDF mixto, ocho destinos, procedencia, cambios concurrentes, alteración y reversión protegida. | Ensayar restauración de originales y claves, límites de infraestructura y tratamiento de ficheros no confiables en el entorno de operación. |
| OWASP A09, MITRE ATT&CK T1041, CIS Controls 8 y 13 | [Transporte local](../tests/connector/local.test.mjs) y pruebas de aceptación verifican destino, salida de datos y exclusión de secretos del registro de llamadas. | Revisar filtros de telemetría y la retención del proveedor. |

Tras el [arranque local](../README.md#primer-arranque-local), ejecuta estas comprobaciones desde la raíz, con `web` y PostgreSQL en marcha. Pest usa la base aislada `tayka_test` de [PHPUnit](../phpunit.xml), creada al [inicializar PostgreSQL](../docker/init.sql). Espera a que termine cualquier otra suite que use la misma base. El [recorrido de navegador](../tests/browser/assistance.spec.ts) usa las credenciales sintéticas del entorno Playwright.

```sh
docker compose exec -T web vendor/bin/pest tests/Feature/Assistance tests/Feature/Mcp tests/Unit/ControllerArchitectureTest.php
docker compose run --rm --no-deps -T node node --test tests/connector/local.test.mjs
docker compose run --rm --no-deps -T node node --run test -- tests/frontend/assistance.test.ts
```
