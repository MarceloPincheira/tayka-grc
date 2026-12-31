# Tayka GRC

**Gobierno, riesgo y cumplimiento para una empresa o un grupo de sociedades.**

Tayka GRC reúne los activos, riesgos, controles y evidencias de un sistema de gestión de seguridad de la información (SGSI). Desde el panel ejecutivo puedes abrir un riesgo, revisar los controles que lo mitigan y consultar qué evidencia presentó cada sociedad.

**[Manual de uso](docs/manual/README.md)** · [Primer arranque](#primer-arranque-local) · [Arquitectura](#arquitectura-del-sistema) · [Componentes](#diagrama-de-componentes) · [Guías](#guías-de-uso) · [Desarrollo](#comandos-de-desarrollo) · [Pruebas](#comprobaciones-locales)

El [manual de uso](docs/manual/README.md) reúne recorridos paso a paso, diagramas de flujo y capturas con datos ficticios. Para leerlo sin conexión, abre [docs/manual/index.html](docs/manual/index.html) en tu copia local. Puedes buscar una tarea, ampliar una imagen o imprimir un capítulo sin iniciar la aplicación.

[![Panel de Tayka GRC con las tarjetas de seguimiento, la matriz de riesgos y el análisis de brechas](docs/manual/imagenes/resumen.png)](docs/manual/imagenes/resumen.png)

*Desde [Resumen](docs/manual/09-gobierno.md#interpretar-el-panel-ejecutivo) puedes elegir la perspectiva del panel y abrir los registros que explican cada cifra.*

## Cómo se consolida el SGSI

Un control puede estar **implementado en 8 de 8 sociedades** y seguir con **verificación pendiente** si falta revisar la evidencia de una de ellas. Desde la ficha del control puedes identificar esa sociedad, el cargo responsable y el respaldo que falta revisar.

| Para responder esta pregunta | Empieza en | Qué puedes consultar |
| --- | --- | --- |
| ¿Qué requiere atención hoy? | **Resumen** | Matriz de riesgos, brechas de madurez, indicadores y plazos pendientes. |
| ¿Qué respalda el cumplimiento? | **Controles** | Aplicabilidad, obligaciones legales, pruebas de medidas, evidencias y versiones documentales. |
| ¿Qué se vería afectado por un incidente? | **Inventario** | Dependencias entre activos, procesos, servicios, proveedores e integraciones de clientes. |
| ¿Quién debe actuar? | **Acciones** y **Responsabilidades** | Hallazgo de origen, plazo, cargo responsable y titular vigente en cada empresa. |

| [Cobertura por sociedad](docs/manual/04-controles.md#encontrar-un-control-y-comprobar-su-cobertura) | [Riesgo inherente y residual](docs/manual/06-riesgos.md#interpretar-las-matrices-y-localizar-escenarios) |
| --- | --- |
| [![Ficha de un control con la implementación y verificación por sociedad](docs/manual/imagenes/control-grupo.png)](docs/manual/imagenes/control-grupo.png) | [![Matrices de riesgo inherente y residual y escenarios registrados](docs/manual/imagenes/riesgos.png)](docs/manual/imagenes/riesgos.png) |
| Comprueba qué empresa debe aportar o revisar un respaldo. | Compara las dos matrices y abre los escenarios de una celda. |

## Arquitectura del sistema

Tayka GRC es un **monolito modular**. La aplicación web, el programador de tareas y los trabajadores de Horizon ejecutan el mismo código Laravel en tres contenedores. El [entorno local](compose.yaml) expone la aplicación en `127.0.0.1:8080` y mantiene PostgreSQL y Redis en la red interna.

```mermaid
flowchart TB
    accTitle: Arquitectura de Tayka GRC
    accDescr: La web y el programador de Laravel usan PostgreSQL y una cola Redis. Horizon entrega los avisos. La web también utiliza caché y almacenamiento privado.
    UI["Vue 3 · TypeScript<br/>Navegador"] -->|Inertia| WEB
    AI["ChatGPT o Claude<br/>Acceso opcional"] -.->|MCP · OAuth| WEB
    LOCAL["ChatGPT Desktop, Codex CLI<br/>Claude Code o Desktop"] -.->|stdio| CLI["Conector local"]
    CLI -.->|Sesión personal| WEB
    WEB["Laravel 13 · PHP 8.4<br/>Aplicación web"]
    SCHED["Scheduler<br/>Revisiones y plazos"]
    WORK["Horizon<br/>Entrega de avisos"]

    WEB --> CACHE[("Redis<br/>Caché")]
    WEB --> FILES[("Archivos privados<br/>Disco local o S3")]
    WEB --> DB[("PostgreSQL 17<br/>Datos y bitácora")]
    WEB --> QUEUE[("Redis<br/>Cola persistente")]
    SCHED --> QUEUE
    SCHED --> DB
    QUEUE --> WORK
    WORK --> DB

    classDef main fill:#10303d,stroke:#10303d,color:#fff
    classDef store fill:#e1f8f2,stroke:#0d796c,color:#113d39
    classDef client fill:#eff5fa,stroke:#64798b,color:#10303d
    class WEB,SCHED,WORK main
    class DB,CACHE,QUEUE,FILES store
    class UI,AI,LOCAL,CLI client
```

- **Interfaz y acceso.** Inertia conecta Laravel con Vue 3 y TypeScript. La interfaz usa Tailwind CSS y PrimeVue. El [conector remoto](docs/conector-mcp.md) permite consultas delegadas. El [conector local](docs/asistencia-local.md) ofrece operaciones por usuario, cliente y clasificación. Ambos son opcionales.
- **Persistencia.** PostgreSQL conserva registros, relaciones, versiones, decisiones y bitácora. Los archivos se guardan en [almacenamiento privado](config/filesystems.php), con disco local por defecto y un adaptador S3 configurable.
- **Trabajo en segundo plano.** Scheduler revisa plazos y vencimientos. La aplicación encola los avisos en una instancia de Redis separada de la caché. Horizon procesa cada aviso y [vuelve a comprobar su visibilidad](app/Support/DeliverNotice.php) antes de entregarlo.

Para preparar un despliegue, revisa la [arquitectura técnica](Tayka-GRC-arquitectura.md) y las [decisiones de operación pendientes](docs/operacion.md), entre ellas el alojamiento, la custodia de claves y la recuperación de datos.

## Diagrama de componentes

Los nombres del diagrama corresponden a los módulos de [`app/`](app/). Las flechas identifican las principales consultas y operaciones entre ellos. Todos comparten la misma base de datos PostgreSQL. Cada módulo valida en el servidor los permisos sobre sus registros.

```mermaid
flowchart TB
    accTitle: Módulos de Tayka GRC y base de datos
    accDescr: Identity gestiona el acceso. Workspace, Diligence, Exchange y Mcp interactúan con Risk y Compliance. Support registra eventos y entrega avisos. Assistance incorpora fuentes, Review coordina revisiones y Extension gestiona continuidad, capacitación, cambios y privacidad. Los once módulos comparten PostgreSQL.
    ID["Identity<br/>Cargos y permisos"] -->|Identidad y acceso| SGSI

    subgraph SGSI["Operaciones del SGSI"]
        direction TB
        W["Workspace<br/>Inventario y panel"]
        D["Diligence<br/>Cuestionarios"]
        E["Exchange<br/>Excel"]
        M["Mcp<br/>Consultas remotas"]
        A["Assistance<br/>Incorporación y MCP local"]
        V["Review<br/>Documentos y dirección"]
        X["Extension<br/>Continuidad, capacitación,<br/>cambios y privacidad"]

        W -->|Cobertura y riesgo| CORE
        D -->|Respaldos y compromisos| CORE
        E -->|Acciones y benchmarks| CORE
        M -->|Solo lectura| CORE
        A -->|Registros confirmados| W
        A -->|Fuentes y propuestas| CORE
        V -->|Versiones y auditorías| CORE
        X -->|Dependencias y cargos| W
        X -->|Incidentes y mejoras| R

        subgraph CORE["Evaluación y seguimiento"]
            direction LR
            R["Risk<br/>Riesgos y acciones"] -->|Consulta controles| C["Compliance<br/>Controles y evidencias"]
        end
    end

    SGSI -->|Eventos y avisos| S["Support<br/>Bitácora y notificaciones"]
    SGSI --> DB[("PostgreSQL 17<br/>Base de datos compartida")]
    S --> DB
    ID --> DB

    classDef core fill:#10303d,stroke:#10303d,color:#fff
    classDef shared fill:#e1f8f2,stroke:#0d796c,color:#113d39
    classDef feature fill:#eff5fa,stroke:#64798b,color:#10303d
    class C,R core
    class ID,S,DB shared
    class W,D,E,M,A,V,X feature
    style CORE fill:#419d99,fill-opacity:0.10,stroke:#75909b
    style SGSI fill:#64798b,fill-opacity:0.04,stroke:#75909b
```

| Módulo | Responsabilidad e interacción |
| --- | --- |
| [`Identity`](app/Identity/) | Autentica con segundo factor y administra cuentas, empresas, personas, cargos y la matriz RACI. Los demás módulos comprueban los permisos y la vigencia de las asignaciones. |
| [`Workspace`](app/Workspace/) | Gestiona activos, servicios, procesos, proveedores, clientes y contratos. El [panel ejecutivo](app/Workspace/Queries/DashboardQuery.php) combina la cobertura de `Compliance` y la exposición de `Risk`. También reúne Mi trabajo, calendario, indicadores, búsqueda, bandeja y comunicaciones. |
| [`Compliance`](app/Compliance/) | Relaciona marcos, controles y obligaciones con documentos y evidencias. Aporta los resultados de implementación, verificación y madurez a los demás módulos. |
| [`Risk`](app/Risk/) | Evalúa escenarios sobre activos y procesos de `Workspace` y consulta los controles de `Compliance`. Vincula tratamientos, incidentes, auditorías, acciones y decisiones del comité. |
| [`Diligence`](app/Diligence/) | Prepara cuestionarios y entregas a terceros. Comprueba el acceso a los respaldos de `Compliance` y vincula compromisos con acciones de `Risk`. |
| [`Exchange`](app/Exchange/) | Exporta datos autorizados a Excel. Permite revisar lotes de acciones antes de aplicarlos en `Risk` e importar resultados de CIS Benchmarks en `Compliance`. |
| [`Assistance`](app/Assistance/) | Recibe fuentes, prepara simulaciones y comprueba la procedencia de las altas y modificaciones. El [proceso local](connector/) consulta las operaciones que tiene autorizadas y transmite propuestas para revisión. |
| [`Review`](app/Review/) | Conserva revisiones, comentarios y aprobaciones de documentos. Compone expedientes e informes con los datos de cumplimiento, riesgos e indicadores a los que tiene acceso el usuario. |
| [`Extension`](app/Extension/) | Relaciona continuidad, formación, cambios y privacidad con el inventario, los cargos, los incidentes y las acciones de mejora. |
| [`Mcp`](app/Mcp/) | Ofrece a ChatGPT y Claude consultas de solo lectura sobre controles, madurez, riesgos, documentos vigentes y solicitudes de evidencia. `Identity` permite revocar cada conexión desde el perfil. |
| [`Support`](app/Support/) | Registra eventos de los módulos en la bitácora y entrega avisos a la bandeja de los destinatarios autorizados. |

**Ejemplo de interacción.** Ante un hallazgo de auditoría, `Risk` permite crear una acción y asociarla a dos riesgos. La acción conserva un único responsable y plazo. El equipo evalúa su efecto en cada riesgo por separado. El panel de `Workspace` muestra la exposición resultante y permite volver a los escenarios.

## Primer arranque local

Necesitas Git, Docker con Compose, [just](https://just.systems/), una terminal POSIX y OpenSSL. Prepara el entorno y comprueba el estado de los servicios desde la raíz del repositorio.

```sh
just setup
just status
```

La receta [`setup`](justfile) crea `.env` si falta, configura el hook de Git, instala dependencias, compila la interfaz, aplica migraciones e inicia los servicios. Conserva `.env` en local. El [script de inicio](bin/init-env) genera la clave de la aplicación y la contraseña de PostgreSQL en la primera ejecución.

### Primer acceso al GRC

1. Crea la cuenta del oficial de seguridad de la información (OSI) con un correo propio desde una consola autorizada.

   ```sh
   just oficial oficial@example.org
   ```

2. Introduce la contraseña cuando la consola la solicite. Usa al menos 14 caracteres y un máximo de 72 bytes. El comando asigna el rol de oficial a una cuenta nueva y registra el alta en la bitácora.
3. Abre [Iniciar sesión](http://localhost:8080/login), vincula un autenticador TOTP y guarda los códigos de recuperación.
4. En **Organización**, registra las sociedades, las personas, las áreas, los cargos y las funciones. Asigna los titulares y define la vigencia de cada asignación.

Si la organización necesita designar al oficial desde la interfaz, el flujo alternativo de arranque se inicia con `just artisan tayka:bootstrap correo@example.org`.

### Datos base y ejemplos

| Comando | Efecto |
| --- | --- |
| `just artisan db:seed` | Restablece los roles estructurales sin duplicarlos. Si se configura `TAYKA_ISO_SEED_PATH`, también importa el catálogo autorizado. |
| `just examples` | Agrega [datos ficticios de revisión](docs/datos-revision.md) a la instalación actual. Requiere almacenamiento privado local y un único oficial activo. |

> **Usa una instalación de pruebas para los ejemplos.** El arranque normal deja los datos de demostración fuera del SGSI. La carga opcional crea registros de negocio y puede añadir la primera declaración de alcance del grupo si el historial está vacío.

<details>
<summary>Preparar el catálogo ISO del SGSI</summary>

El repositorio contiene el importador y muestras ficticias. Los textos de las normas se obtienen a partir de los dos PDF autorizados de la organización.

1. Genera el lote con `python3 -B bin/iso/catalog.py -- PDF_27001 PDF_27002` y redirige la salida a un archivo JSON privado.
2. Monta el archivo en el contenedor `web` y configura `TAYKA_ISO_SEED_PATH` con la ruta interna. Si el archivo configurado falta o es inválido, la carga falla.
3. Ejecuta `just artisan db:seed` y revisa el resultado en [Controles → Catálogo ISO](http://localhost:8080/controles?catalog=iso).

La [guía del catálogo ISO](docs/catalogo-iso.md) explica los requisitos y la importación directa sin archivo intermedio.

</details>

## Guías de uso

Empieza por el [índice de capítulos](docs/manual/README.md#encuentra-tu-tarea) o busca en el [índice por función](docs/manual/README.md#índice-por-función). Para seguir un caso completo, consulta [cómo comprobar una restauración en dos sociedades](docs/manual/README.md#ejemplo-de-principio-a-fin). Las guías siguientes amplían los procedimientos de cada módulo.

| Área | Documentación |
| --- | --- |
| Trabajo diario | [Agenda, perspectivas, favoritos, búsqueda y edición por lote](docs/trabajo-diario.md) |
| Ingreso de fuentes | [Carpetas, ZIP, hojas de cálculo, OCR en español y MCP local para ChatGPT, Codex y Claude](docs/asistencia-local.md) |
| Seguimiento | [Mapa de impacto, acciones correctivas, excepciones y recertificación](docs/relaciones-eficacia.md) |
| Auditoría y dirección | [Revisión documental, expedientes, cortes e informes](docs/revision-direccion.md) |
| Gestión operativa | [Continuidad, capacitación, cambios y privacidad](docs/ampliaciones.md) |
| Programa de capacitación | [Nómina y activos](docs/nomina-activos.md) · [Convocar, evaluar y certificar](docs/ampliaciones.md#organizar-el-plan-anual) |
| Custodia del SGSI | [Cotejar originales, firmar el manifiesto y verificar la migración](docs/custodia-documental.md) |
| Incorporación del SGSI | [Recorrido de incorporación y evaluación](docs/incorporacion-y-evaluacion-sgsi.md) · [Edición por módulo](docs/edicion-contextual.md) |
| Organización | [Grupo, sociedades y servicios compartidos](docs/alcance-grupo.md) · [Titulares y reasignaciones](docs/continuidad-cargos.md) |
| Cumplimiento | [Biblioteca, transcripción enriquecida e historial de versiones](docs/gestion-documental.md) · [Plantillas y editor visual](docs/gestion-documental.md#diseñar-una-plantilla) · [Logo de la organización en Word y Markdown](docs/gestion-documental.md#configurar-el-logo-de-la-organización) · [Controles y evidencias](docs/auditoria/cumplimiento.md) |
| Gestión del riesgo | [Riesgos, comité y debida diligencia](docs/riesgos-y-diligencia.md) · [Panel ejecutivo](docs/auditoria/panel.md) |
| Integraciones | [Intercambio Excel](docs/intercambio.md) · [Consultas MCP con ChatGPT y Claude](docs/conector-mcp.md) |

El [alcance funcional](GRC-alcance-funcional.md) conserva la numeración de las 28 funciones originales y añade las consultas delegadas de la función 29. La [matriz de trazabilidad](openspec/changes/desarrollo-completo-tayka-grc/trazabilidad.md) vincula los requisitos con sus pruebas.

Las [especificaciones del roadmap](openspec/changes/roadmap-sgsi/tasks.md) enlazan los criterios de las fases 1 a 7 con su [registro de verificación](openspec/changes/roadmap-sgsi/verificacion.md).

### Actualizar una instalación existente

Respalda la base, los objetos privados y las claves de la instalación. Para incorporar OCR en español, vuelve a construir la imagen web. Aplica las migraciones con los servicios de la misma versión y comprueba que el programador y el procesador de avisos están activos.

```sh
docker compose build web
docker compose up -d --wait web
just migrate
docker compose exec -T web php artisan tayka:verificar-eventos
just build
docker compose up -d --wait horizon scheduler
just status
```

Las migraciones conservan los datos existentes. La carga de ejemplos sigue siendo opcional. Antes de recibir documentación, revisa los [límites de importación](docs/asistencia-local.md#operación-y-límites) y la política de retención de tu organización.

### Investigar cambios y verificar el historial

Antes de habilitar tráfico, migra la base y verifica la cobertura. En **Gobierno → Bitácora → Eventos del sistema** el OSI puede consultar la cuenta, la petición y las diferencias permitidas. La [guía de integridad y custodia](docs/auditoria/integridad-eventos.md) explica cómo crear el primer comprobante externo y contrastarlo después de una restauración. El historial empieza al aplicar la migración.

## Comandos de desarrollo

Ejecuta `just` para ver las recetas disponibles en el [justfile](justfile).

| Comando | Uso |
| --- | --- |
| `just up` / `just down` | Iniciar o detener los servicios conservando los datos. |
| `just status` / `just logs web` | Revisar el estado de los contenedores o seguir los registros de un servicio. |
| `just migrate` | Aplicar las migraciones pendientes. |
| `just build` | Compilar los cambios de Vue y CSS. Recarga el navegador al terminar. |
| `just artisan` | Consultar o ejecutar comandos de Laravel. |

Después de importar documentos, puedes ejecutar `docker compose exec web php artisan tayka:preparar-busqueda-documental` para acelerar las primeras búsquedas. La caché guarda el texto extraído cifrado hasta 24 horas. Si falta, la aplicación lo prepara al consultar. La búsqueda comprueba los permisos en cada petición.

### Búsqueda local y lectura de evidencias

Con las migraciones aplicadas, inicia el servicio de vectores y conecta el servidor web a la red interna mediante `docker compose up -d --build semantic web`. La compilación descarga el modelo multilingüe fijado por revisión y comprueba sus huellas. El motor en ejecución solo usa la red interna, carece de puerto publicado y mantiene vectores en memoria. Para precargar la biblioteca usa `docker compose exec web php artisan tayka:preparar-busqueda-documental --semantica`. Puedes desactivar la inferencia con `SEMANTIC_SEARCH_ENABLED=false` en el entorno de Laravel. Si el motor falla, la búsqueda global conserva las coincidencias de texto.

Las cargas confirmadas de controles aplicables del Anexo A se procesan en la cola de Laravel. Mantén Horizon activo con la misma imagen y acceso al almacén privado que el servidor web. Para incorporar el histórico, sustituye ID_OFICIAL por el identificador de un oficial activo con acceso y ejecuta `docker compose exec web php artisan tayka:preparar-texto-evidencias ID_OFICIAL --batch=50`. El lote controla el tamaño de cada consulta. La orden recorre el histórico pendiente y omite lecturas vigentes. Comprueba la carga de la cola antes de ejecutarla.

El extractor admite archivos de hasta 10 MiB y hasta 256 KiB de texto. Limita los PDF a 40 páginas, las imágenes a 16 megapíxeles y 8192 píxeles por lado y cada extracción a 42 segundos. Tesseract usa español y se aplica a imágenes y páginas sin texto reconocible. Un PDF con una capa de texto incompleta puede requerir revisión. Un fallo conserva la última lectura válida de la misma huella. Consulta las [pruebas del flujo](openspec/changes/evidencias-ocr-controles-iso/verificacion.md).

Para actualizar la edición sin conexión después de editar los capítulos en Markdown, ejecuta `docker compose run --rm --no-deps -T node node docs/manual/lector/generar.mjs`. El [generador](docs/manual/lector/generar.mjs) utiliza las dependencias del proyecto y comprueba los enlaces entre capítulos.

Consulta el [sistema de diseño](docs/sistema-diseno.md) y su [guía interactiva](http://localhost:8080/diseno), disponible en desarrollo y pruebas.

Para **actualizar una instalación con datos**, sigue la [guía de operación](docs/operacion.md#operación-local). Respalda PostgreSQL, los archivos y la configuración. Usa `just tools` para reconstruir las imágenes de Node y Playwright e instalar las dependencias de interfaz. Al actualizar desde las primeras versiones, revisa los permisos de inventario sin tipo y las programaciones de evidencia en pausa antes de reanudarlas.

## Comprobaciones locales

Con los servicios activos, ejecuta `just verify` para verificar el conjunto completo o usa una comprobación específica.

| Comando | Qué comprueba |
| --- | --- |
| `just analyse` | Larastan de nivel 6 sobre los archivos de trabajo, incluidos los cambios sin preparar. |
| `just scan-images` | Trivy sobre las cinco imágenes locales. Falla ante alertas altas o críticas o si falta un informe. |
| `just format-check` | Formato PHP con Pint. |
| `just test` | Pruebas de servidor con Pest en la base separada `tayka_test`. |
| `just frontend-test` | Tipos de TypeScript, pruebas de interfaz con Vitest y transporte del conector local con Node. |
| `just browser-test` | Recorridos de Playwright en escritorio y móvil sobre la última compilación. |
| `just browser-groups` | Grupo opcional y custodia documental en escritorio y móvil. Ejecuta estos recorridos por separado porque modifican la configuración de la base de pruebas. |
| `just verify` | Larastan, integridad del código, Pint, Pest, TypeScript, Vitest, conector, compilación, Playwright con accesibilidad, SGSI, inferencia y OCR, revisión de UX, carga y restauración aislada. |

El [hook de pre-commit](.githooks/pre-commit) y la CI ejecutan Larastan sobre el índice de Git con la [misma configuración de nivel 6](phpstan.neon.dist). Prepara los cambios que quieras analizar antes de ejecutar la verificación completa. En `just verify`, Playwright distribuye la suite general en tres partes con `sh bin/verify-browser`. Cada parte usa una red privada, un servidor, credenciales propias y PostgreSQL en memoria. El comando requiere la compilación de interfaz previa.

<details>
<summary>Revisión visual, accesibilidad y carga</summary>

- `sh bin/review-ux --grupos` comprueba el SGSI y el grupo opcional en serie sobre una base temporal aislada.
- `sh bin/review-ux --busqueda` ejecuta las pruebas de Python y los recorridos de búsqueda semántica y OCR con evidencias sintéticas, en un proyecto temporal de Compose. La primera compilación descarga el modelo y verifica las sumas de los archivos.
- `sh bin/review-ux` genera [capturas y comprobaciones de accesibilidad](docs/auditoria/experiencia.md#repetir-la-revisión) en un entorno desechable.
- `sh bin/review-ux --flujos` recorre [altas, decisiones y cierres](docs/auditoria/flujos-escritorio.md).
- `sh bin/verify-load` repite el [ensayo de concurrencia](docs/auditoria/carga.md) con las imágenes ya construidas.

</details>

## Integración continua

[GitHub Actions](.github/workflows/calidad.yml) ejecuta las verificaciones del proyecto en cada envío de cambios y cada solicitud de integración. También analiza el historial con Gitleaks, revisa las dependencias de Composer y npm y comprueba las [imágenes con Trivy](docs/auditoria/seguridad.md#actualización-del-21-de-diciembre-de-2026). [Dependabot](.github/dependabot.yml) busca actualizaciones semanales de Composer, npm, Docker y GitHub Actions.

<details>
<summary>Repetir los controles adicionales de CI en local</summary>

```sh
docker run --rm --network none -v "$PWD:/src:ro" zricethezav/gitleaks:v8.24.3 git --redact --no-banner --gitleaks-ignore-path /src/.gitleaksignore /src
docker compose run --rm --no-deps -T web composer audit --locked
docker compose run --rm -T node bun audit --audit-level=high
just scan-images
```

La CI usa el npm del ejecutor de GitHub para revisar el bloqueo completo con `npm audit --package-lock-only --ignore-scripts --audit-level=high`. La comprobación local con Bun cubre las dependencias que resuelve para la plataforma local.

</details>

La [auditoría integral](docs/auditoria/README.md) incluye el [alcance de la revisión](openspec/changes/auditoria-integral-tayka-grc/proposal.md), los [hallazgos de seguridad](docs/auditoria/seguridad.md) y la [validación de OWASP Top 10, MITRE ATT&CK y CIS Controls](openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md).
