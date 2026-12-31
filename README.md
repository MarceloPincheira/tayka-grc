# Tayka GRC

Tayka GRC es una plataforma de gobierno, gestión de riesgos y cumplimiento. Desde el panel puedes abrir un riesgo, revisar las evidencias de los controles que lo mitigan y ver quién debe resolver cada hallazgo.

**[Manual de uso](docs/manual/README.md)** · [Primer arranque](#primer-arranque-local) · [Guías](#guías-de-uso) · [Arquitectura](#arquitectura-del-sistema) · [Componentes](#diagrama-de-componentes) · [Seguridad](#seguridad-y-operación) · [Desarrollo](#comandos-de-desarrollo) · [Pruebas](#comprobaciones-locales)

[![Panel de Tayka GRC con las tarjetas de seguimiento, la matriz de riesgos y el análisis de brechas](docs/manual/imagenes/resumen.png)](docs/manual/imagenes/resumen.png)

*Desde [Resumen](docs/manual/09-gobierno.md#interpretar-el-panel-ejecutivo) puedes elegir la perspectiva del panel y abrir los registros que explican cada cifra.*

## Qué puedes hacer en Tayka GRC

| Para responder esta pregunta | Empieza en | Qué puedes consultar |
| --- | --- | --- |
| ¿Qué requiere atención hoy? | [Resumen](docs/manual/09-gobierno.md#interpretar-el-panel-ejecutivo) | Matriz de riesgos, brechas de madurez, indicadores y plazos pendientes. |
| ¿Qué respalda el cumplimiento? | [Controles](docs/manual/04-controles.md#evaluar-la-implementación-y-verificar-el-respaldo) | Aplicabilidad, obligaciones legales, pruebas de medidas, evidencias y versiones documentales. |
| ¿Qué se vería afectado por un incidente? | [Inventario](docs/manual/03-inventario.md#recorrer-dependencias-y-comprobar-el-impacto) | Dependencias entre activos, procesos, servicios, proveedores e integraciones de clientes. |
| ¿Quién debe actuar? | [Acciones](docs/manual/06-riesgos.md#compartir-una-acción-y-verificar-su-resultado) y [Matriz RACI](docs/manual/02-organizacion.md#distribuir-responsabilidades-y-resolver-vacantes) | [Hallazgo de origen](docs/manual/07-incidentes.md#convertir-un-hallazgo-en-una-acción), plazo, cargo responsable y titular vigente. |

| [Verificación de controles](docs/manual/04-controles.md#encontrar-un-control-y-comprobar-su-cobertura) | [Riesgo inherente y residual](docs/manual/06-riesgos.md#interpretar-las-matrices-y-localizar-escenarios) |
| --- | --- |
| [![Ficha de un control con su estado de implementación y las evidencias de verificación](docs/manual/imagenes/control-grupo.png)](docs/manual/imagenes/control-grupo.png) | [![Matrices de riesgo inherente y residual y escenarios registrados](docs/manual/imagenes/riesgos.png)](docs/manual/imagenes/riesgos.png) |
| Identifica qué controles ya se implementaron y cuáles aún requieren evidencia. | Compara las dos matrices y abre los escenarios de una celda. |

## Primer arranque local

Necesitas Git, Docker con el comando `docker compose`, [just](https://just.systems/), una terminal POSIX y OpenSSL. Ten a mano una aplicación de autenticación TOTP para el primer ingreso. PHP, Composer, Node y Bun se ejecutan en contenedores.

Clona el repositorio y entra en la carpeta del proyecto.

```sh
git clone https://github.com/MarceloPincheira/tayka-grc.git
cd tayka-grc
git switch feature/alcance-empresas-matriz-legal
```

**Si el puerto 8080 está ocupado**, ejecuta `sh bin/init-env`, añade `APP_PORT=8081` y ajusta `APP_URL=http://localhost:8081` en `.env`. Usa ese puerto también en los enlaces locales.

Con Docker en marcha, prepara el entorno. La primera ejecución descarga imágenes y dependencias.

```sh
just setup
just status
```

En `just status` comprueba que `web`, `horizon` y `scheduler` estén en marcha y que `postgres`, `cache` y `queue` indiquen `healthy`. Abre [Iniciar sesión](http://localhost:8080/login). Si el servidor tarda en responder, revisa `just logs web`.

La receta [`setup`](justfile) configura `.githooks` como directorio de hooks de Git para este clon, construye las imágenes, instala las dependencias, compila la interfaz y aplica las migraciones. El [script de inicio](bin/init-env) genera `APP_KEY` y `DB_PASSWORD` al crear `.env` desde [`.env.example`](.env.example). Si `.env` ya existe, comprueba que ambas variables tengan valor. El script conserva el archivo sin modificarlo. Guarda las claves fuera del control de versiones.

Esta rama añade la [búsqueda por significado](#búsqueda-local-y-lectura-de-evidencias). Para utilizarla, inicia `semantic` por separado. Puedes explorar la aplicación con la búsqueda de texto desde el primer arranque.

### Primer acceso al GRC

Los pasos siguientes crean la cuenta del primer oficial de seguridad de la información (OSI) desde la consola.

<details>
<summary>Alternativa para designar al primer OSI desde la interfaz</summary>

En una instalación sin cuentas, ejecuta `just artisan tayka:bootstrap correo@example.org` en lugar del alta directa. Entra con esa cuenta, vincula el autenticador y [crea la ficha y la cuenta](docs/manual/02-organizacion.md#crear-una-ficha-y-habilitar-la-cuenta) de la persona designada. Habilita al OSI en **Accesos** y pulsa **Finalizar arranque** en **Organización**. La sesión de arranque se cierra y la cuenta inicial queda desactivada.

</details>

1. En una consola autorizada, sustituye el correo de ejemplo por el que usarás para entrar.

   ```sh
   just oficial oficial@example.org
   ```

2. Escribe la contraseña cuando la consola la solicite. Usa al menos 14 caracteres y un máximo de 72 bytes. El [comando de alta](app/Identity/Console/Commands/CreateOfficerCommand.php) registra la operación en la bitácora.
3. [Inicia sesión](http://localhost:8080/login), [vincula el autenticador](docs/manual/01-primeros-pasos.md#iniciar-sesión-por-primera-vez) y guarda los códigos de recuperación en un lugar privado.
4. En [Organización → Empresas](docs/manual/02-organizacion.md#registrar-sociedades-y-configurar-el-grupo) puedes registrar una empresa o agregar varias y gestionarlas como grupo.
5. Registra a las personas y [asigna los cargos](docs/manual/02-organizacion.md#asignar-un-cargo-y-cambiar-de-titular). Luego [define el alcance de un servicio](docs/manual/02-organizacion.md#declarar-el-alcance-y-registrar-un-servicio-compartido) en tu sistema de gestión de seguridad de la información (SGSI).

Mientras haya un OSI habilitado, los [cambios de oficial](docs/operacion.md#relevo-y-baja-del-oficial-de-seguridad) se tramitan desde **Accesos**.

### Datos base y ejemplos

El arranque crea los roles necesarios sin cargar ejemplos. Ejecuta `just examples` solo en **una instalación de pruebas** con almacenamiento privado local y un único OSI activo. La [carga de datos ficticios](docs/datos-revision.md) crea registros que afectan a los indicadores, el historial y los avisos. En un directorio vacío, sin grupo ni declaraciones previas, también crea un grupo ficticio y su primera declaración de alcance.

Sigue un riesgo desde la evaluación inicial hasta la evidencia que respalda el resultado.

1. En **Activos y riesgos → Riesgos**, busca **Privilegios excesivos en el portal de operaciones**. Compara el riesgo inherente (20) con el último residual (10).
2. En **Cumplimiento → Controles → Estado de controles**, busca `NX-ACC`. Pulsa **Ver detalle** y consulta el informe **Revisión de accesos al portal** que respalda el control.
3. Compara el resultado con `NX-REC`, el control de continuidad del portal. Figura como implementado, pero la [prueba de restauración corregida](docs/manual/05-documentos.md#presentar-revisar-y-corregir-una-evidencia) sigue pendiente de aprobación.

<details>
<summary>Preparar el catálogo ISO del SGSI</summary>

El repositorio incluye un importador y muestras ficticias. Para importar las ediciones admitidas de ISO 27001 y 27002, sigue la [guía del catálogo ISO](docs/catalogo-iso.md#instalación-local-reproducible). Necesitas los dos PDF autorizados que reconoce el extractor, Bash y Python 3.10 o posterior con las dependencias de la guía. Mantén los originales fuera del repositorio.

- [`bin/import-iso`](bin/import-iso) permite comprobar el lote con `--check` e importarlo con `--apply` sin crear un archivo intermedio.
- Si dispones de un lote JSON autorizado, móntalo en `web` y configura `TAYKA_ISO_SEED_PATH` con la ruta dentro del contenedor. Ejecuta `just artisan db:seed`. Si la ruta configurada falta o el lote es inválido, la carga falla. Sin esa variable, [el comando](database/seeders/DatabaseSeeder.php) solo repone roles estructurales faltantes.
- Revisa el resultado en [Controles → Catálogo ISO](http://localhost:8080/controles?catalog=iso).

</details>

## Guías de uso

El manual de uso incluye recorridos paso a paso y capturas con datos ficticios. Para buscar tareas, ampliar imágenes o imprimir un capítulo sin iniciar la aplicación, abre [`docs/manual/index.html`](docs/manual/index.html) en tu copia local.

Empieza por el [índice de capítulos](docs/manual/README.md#encuentra-tu-tarea) o busca en el [índice por función](docs/manual/README.md#índice-por-función). Para seguir un caso completo, consulta [cómo comprobar una restauración y dar seguimiento a los resultados](docs/manual/README.md#ejemplo-de-principio-a-fin). Las guías siguientes amplían los procedimientos de cada módulo.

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
| Organización | [Alcance del SGSI y servicios compartidos](docs/alcance-grupo.md) · [Titulares y reasignaciones](docs/continuidad-cargos.md) |
| Documentos | [Biblioteca, transcripción enriquecida e historial de versiones](docs/gestion-documental.md) · [Plantillas y editor visual](docs/gestion-documental.md#diseñar-una-plantilla) · [Logo de la organización en Word y Markdown](docs/gestion-documental.md#configurar-el-logo-de-la-organización) |
| Cumplimiento | [Aplicabilidad y matriz legal](docs/manual/04-controles.md) · [Solicitudes y revisión de evidencias](docs/manual/05-documentos.md#solicitar-evidencias-y-programar-entregas) · [Pruebas de cumplimiento](docs/auditoria/cumplimiento.md) |
| Gestión del riesgo | [Riesgos, comité y debida diligencia](docs/riesgos-y-diligencia.md) · [Panel ejecutivo](docs/auditoria/panel.md) |
| Integraciones | [Intercambio Excel](docs/intercambio.md) · [Consultas MCP con ChatGPT y Claude](docs/conector-mcp.md) |

El [alcance funcional](GRC-alcance-funcional.md) conserva la numeración original. La función 11, guardias y escalamiento, se retiró. La 29 incorpora las consultas delegadas. El manual reúne las 28 funciones activas. La [matriz de trazabilidad](openspec/changes/desarrollo-completo-tayka-grc/trazabilidad.md) vincula los requisitos con sus pruebas.

Las [tareas del plan de desarrollo](openspec/changes/roadmap-sgsi/tasks.md) enlazan los criterios de las fases 1 a 7 con su [registro de verificación](openspec/changes/roadmap-sgsi/verificacion.md).

## Arquitectura del sistema

Tayka GRC es un **monolito modular**. La aplicación web, el programador de tareas y los trabajadores de Horizon ejecutan el mismo código Laravel en tres contenedores. El [entorno local](compose.yaml) expone la aplicación en `127.0.0.1:8080` por defecto y mantiene PostgreSQL y Redis sin puertos publicados.

```mermaid
flowchart TB
    accTitle: Arquitectura de Tayka GRC
    accDescr: La web y el programador de Laravel usan PostgreSQL y una cola Redis. Horizon entrega los avisos y procesa evidencias. El servicio de búsqueda por significado es opcional. La web también utiliza caché y almacenamiento privado.
    UI["Vue 3 · TypeScript<br/>Navegador"] -->|Inertia| WEB
    AI["ChatGPT o Claude<br/>Acceso opcional"] -.->|MCP · OAuth| WEB
    LOCAL["ChatGPT Desktop, Codex CLI<br/>Claude Code o Desktop"] -.->|stdio| CLI["Conector local"]
    CLI -.->|Sesión personal| WEB
    WEB["Laravel 13 · PHP 8.4<br/>Aplicación web"]
    SCHED["Scheduler<br/>Revisiones y plazos"]
    WORK["Horizon<br/>Avisos y lectura de evidencias"]

    WEB --> CACHE[("Redis<br/>Caché")]
    WEB --> FILES[("Archivos privados<br/>Disco local o S3")]
    WEB --> DB[("PostgreSQL 17<br/>Datos y bitácora")]
    WEB --> QUEUE[("Redis<br/>Cola persistente")]
    SCHED --> QUEUE
    SCHED --> DB
    QUEUE --> WORK
    WORK --> DB
    WORK --> FILES
    WEB -.->|Red interna| SEM["semantic<br/>Búsqueda por significado"]

    classDef main fill:#10303d,stroke:#10303d,color:#fff
    classDef store fill:#e1f8f2,stroke:#0d796c,color:#113d39
    classDef client fill:#eff5fa,stroke:#64798b,color:#10303d
    class WEB,SCHED,WORK,SEM main
    class DB,CACHE,QUEUE,FILES store
    class UI,AI,LOCAL,CLI client
```

- **Interfaz y acceso.** Inertia conecta Laravel con Vue 3 y TypeScript. La interfaz usa Tailwind CSS y PrimeVue. El [conector remoto](docs/conector-mcp.md) permite consultas delegadas. El [conector local](docs/asistencia-local.md) ofrece operaciones por usuario, cliente y clasificación. Ambos son opcionales.
- **Persistencia.** PostgreSQL conserva registros, relaciones, versiones, decisiones y bitácora. Los archivos se guardan en [almacenamiento privado](config/filesystems.php), con disco local por defecto y un adaptador S3 configurable.
- **Trabajo en segundo plano.** Scheduler revisa plazos y vencimientos. La aplicación encola los avisos en una instancia de Redis separada de la caché. Horizon procesa cada aviso y [vuelve a comprobar su visibilidad](app/Support/DeliverNotice.php) antes de entregarlo.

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

## Seguridad y operación

El [entorno de Compose](compose.yaml) usa el servidor de desarrollo de Laravel y monta el código local. Antes de desplegar, revisa la [arquitectura técnica](Tayka-GRC-arquitectura.md#8-decisiones-abiertas) y las [decisiones de operación](docs/operacion.md#límites-del-entorno-comprobado) sobre alojamiento, HTTPS, custodia de claves, copias y recuperación.

- **Accesos.** El segundo factor es obligatorio. Los [permisos vigentes](Tayka-GRC-arquitectura.md#4-identidad-y-accesos) determinan qué puede hacer cada persona sobre una empresa o un registro. Los filtros solo acotan la vista.
- **Datos privados.** Con `PRIVATE_DISK=local` los archivos se guardan en `storage/app/private`. Para usar S3, revisa el [adaptador](config/filesystems.php) y valida los permisos del almacenamiento privado. Protege las claves necesarias para recuperar los archivos y el segundo factor.
- **Asistentes opcionales.** El [acceso remoto de solo lectura](docs/conector-mcp.md#datos-que-pueden-salir-de-la-instalación) viene desactivado (`MCP_ENABLED=false`). La [asistencia local](docs/asistencia-local.md#preparar-una-conexión-local) se autoriza por separado. Revisa qué información puede recibir el proveedor antes de conectar un asistente.
- **Información pública.** Usa datos ficticios en ejemplos, capturas, pruebas y contribuciones. Mantén fuera del repositorio y de los informes públicos los datos de clientes, las credenciales, los códigos de recuperación, los archivos privados y los registros de la instalación.

### Actualizar una instalación existente

1. Respalda PostgreSQL, los archivos privados y la configuración. Conserva las claves por separado. Registra la revisión y las imágenes actuales.
2. Detén el tráfico y las escrituras. Sigue el [procedimiento de actualización local](docs/operacion.md#1-detener-la-aplicación-y-aplicar-la-actualización) para detener los procesos de Laravel, instalar las dependencias y aplicar las migraciones.
3. [Verifica las migraciones y el historial](docs/operacion.md#2-verificar-antes-de-reanudar-las-escrituras) antes de reiniciar Laravel. Si cambian los permisos, comprueba también los [accesos](docs/operacion.md#activación-controlada-de-los-permisos) y guarda el informe en privado. Si falla una comprobación, mantén la aplicación detenida e investiga el resultado.
4. Arranca los servicios de la misma revisión con `just up`. Comprueba `just status`, `just artisan migrate:status`, `just artisan horizon:status`, `just artisan schedule:list` y `just artisan queue:failed`. Prueba el segundo factor y la bandeja. Antes de recibir documentación, revisa los [límites de importación](docs/asistencia-local.md#operación-y-límites).

### Investigar cambios y verificar el historial

En **Gobierno → Bitácora → Eventos del sistema** el OSI puede consultar la cuenta, la petición y las diferencias permitidas. La cobertura del historial técnico empieza al aplicar su migración. La [guía de integridad y custodia](docs/auditoria/integridad-eventos.md) explica cómo emitir un comprobante externo y contrastarlo tras una restauración.

### Búsqueda local y lectura de evidencias

**Biblioteca.** La búsqueda comprueba los permisos en cada consulta. La caché guarda el texto extraído cifrado hasta 24 horas. Puedes precargarla después de importar documentos con `just artisan tayka:preparar-busqueda-documental`.

**Búsqueda por significado.** El servicio `semantic` se inicia por separado después de `just setup` o `just up`. Con las migraciones aplicadas, arranca el motor y prepara los vectores de la biblioteca.

```sh
docker compose up -d --wait --build semantic web
just artisan tayka:preparar-busqueda-documental --semantica
```

La primera compilación [descarga el modelo multilingüe](docker/semantic/Dockerfile) y verifica sus archivos. El servicio funciona en una red interna sin puerto publicado y mantiene los vectores en memoria. Si el motor falla, la búsqueda conserva las coincidencias de texto. Para desactivar la inferencia, define `SEMANTIC_SEARCH_ENABLED=false` en `.env` y reinicia los procesos de Laravel.

**Lectura de evidencias.** Horizon procesa los adjuntos confirmados de controles aplicables del Anexo A de ISO 27001. Debe usar la misma imagen y el mismo almacenamiento privado que `web`. Para incorporar el histórico, comprueba la carga de la cola y ejecuta `just artisan tayka:preparar-texto-evidencias ID_OFICIAL --batch=50` con el identificador de un OSI activo autorizado. El tamaño de lote limita cada consulta. La orden recorre todo el histórico pendiente y omite lecturas vigentes.

El extractor admite archivos de hasta 10 MiB y hasta 256 KiB de texto. Limita los PDF a 40 páginas, las imágenes a 16 megapíxeles y 8192 píxeles por lado y cada extracción a 42 segundos. Tesseract usa español y se aplica a imágenes y páginas sin texto reconocible. Un PDF con una capa de texto incompleta puede requerir revisión. Un fallo conserva la última lectura válida de la misma huella. Consulta las [pruebas del flujo](openspec/changes/evidencias-ocr-controles-iso/verificacion.md).

## Comandos de desarrollo

Ejecuta `just` para ver las recetas disponibles en el [justfile](justfile).

| Comando | Uso |
| --- | --- |
| `just up` / `just down` | Iniciar o detener los servicios conservando los datos. |
| `just status` / `just logs web` | Revisar el estado de los contenedores o seguir los registros de un servicio. |
| `just tools` | Reconstruir las imágenes de Node y Playwright y reinstalar las dependencias de interfaz. |
| `just migrate` | Aplicar las migraciones pendientes. |
| `just build` | Compilar los cambios de Vue y CSS. Recarga el navegador al terminar. |
| `just artisan` | Consultar o ejecutar comandos de Laravel. |

Para actualizar la edición sin conexión después de editar los capítulos en Markdown, ejecuta `docker compose run --rm --no-deps -T node node docs/manual/lector/generar.mjs`. El [generador](docs/manual/lector/generar.mjs) utiliza las dependencias del proyecto y comprueba los enlaces entre capítulos.

### Cómo contribuir

Sigue las [convenciones del proyecto](AGENTS.md). Para cambiar un comportamiento, define los criterios de aceptación en [OpenSpec](openspec/changes/) y aplica TDD. Comprueba que la prueba falle por el comportamiento pendiente, implementa el cambio y refactoriza con las pruebas en verde. El ejecutable `.tools/openspec` es local y se instala por separado.

- Organiza cada cambio [por módulo](Tayka-GRC-arquitectura.md#3-organización-del-código). Obtén la identidad de la sesión, valida la entrada con Spatie Laravel Data y comprueba la autorización en el servidor, también en trabajos y descargas.
- Al modificar la interfaz, reutiliza los [componentes de diseño](resources/js/Design/) y las [convenciones de Tailwind CSS y PrimeVue](docs/sistema-diseno.md). La [guía interactiva](http://localhost:8080/diseno) está disponible en desarrollo y pruebas.
- Conserva `composer.lock` y `package-lock.json` junto a sus manifiestos. El [instalador de interfaz](bin/install-frontend) usa Bun con `package-lock.json` como único bloqueo. Node ejecuta las herramientas.
- Antes de cada commit, revisa los cambios preparados y el mensaje para excluir datos de clientes y secretos. El [hook de Git](.githooks/pre-commit) ejecuta Larastan en el contenedor.

## Comprobaciones locales

Después de `just setup`, mantén los servicios activos. Ejecuta `just verify` para recorrer la [secuencia local](bin/verify) o elige una comprobación concreta.

| Comando | Qué comprueba |
| --- | --- |
| `just analyse` | Larastan de nivel 6 sobre los archivos de trabajo, incluidos los cambios sin preparar. |
| `just format-check` | Formato PHP con Pint. |
| `just test` | Pruebas de servidor con Pest en la base separada `tayka_test`. |
| `just frontend-test` | Tipos de TypeScript, pruebas de interfaz con Vitest y transporte del conector local con Node. |
| `just browser-test` | Playwright en escritorio y móvil sobre `tayka_test_browser`. Si cambiaste la interfaz, ejecuta primero `just build`. |
| `just browser-groups` | Grupo opcional y custodia documental en escritorio y móvil. Ejecuta estos recorridos por separado porque modifican la configuración de la base de pruebas. |
| `just verify` | Larastan, integridad del código, Pint, Pest, TypeScript, Vitest, conector, compilación, Playwright con accesibilidad, SGSI, inferencia y OCR, revisión de UX, carga y restauración aislada. |

El hook y la CI ejecutan Larastan con la [configuración de nivel 6](phpstan.neon.dist) sobre el índice de Git. Prepara los cambios que quieras analizar y comprueba que `composer.lock` coincida con la versión preparada. La [prueba de integridad del código](bin/test-source) usa `HEAD`.

`just verify` compila la interfaz antes de lanzar [Playwright en tres partes](bin/verify-browser). Cada una usa una red privada, un servidor, credenciales propias y PostgreSQL en memoria. La CI añade [controles de secretos, dependencias e imágenes](#integración-continua).

<details>
<summary>Revisión visual, accesibilidad y carga</summary>

- `sh bin/review-ux --grupos` comprueba el SGSI y el grupo opcional en serie sobre una base temporal aislada.
- `sh bin/review-ux --busqueda` ejecuta las pruebas de Python y los recorridos de búsqueda semántica y OCR con evidencias sintéticas, en un proyecto temporal de Compose. La primera compilación descarga el modelo y verifica las sumas de los archivos.
- `sh bin/review-ux` genera [capturas y comprobaciones de accesibilidad](docs/auditoria/experiencia.md#repetir-la-revisión) en un entorno desechable.
- `sh bin/review-ux --flujos` recorre [altas, decisiones y cierres](docs/auditoria/flujos-escritorio.md).
- `sh bin/verify-recovery` ejecuta el [ensayo aislado de respaldo y restauración](docs/operacion.md#ensayo-de-respaldo-y-restauración).
- `sh bin/verify-load` repite el [ensayo de concurrencia](docs/auditoria/carga.md) con las imágenes ya construidas.

</details>

## Integración continua

[GitHub Actions](.github/workflows/calidad.yml) ejecuta las verificaciones del proyecto en cada envío de cambios y cada solicitud de integración. También analiza el historial con Gitleaks, revisa las dependencias de Composer y npm y comprueba las [imágenes con Trivy](bin/scan-images). [Dependabot](.github/dependabot.yml) busca actualizaciones semanales de Composer, npm, Docker y GitHub Actions.

`just scan-images` revisa las imágenes de `web`, `postgres`, `queue`, `node` y `browser`. Falla si detecta alertas altas o críticas o si falta un informe. La CI también construye `semantic` para sus pruebas. Esa imagen queda fuera de este análisis.

<details>
<summary>Ejecutar controles adicionales en local</summary>

Ejecuta estos comandos en la raíz del clon. Para que Gitleaks lea el historial desde el contenedor, el directorio `.git` debe estar dentro de la carpeta montada. Si usas un árbol de trabajo enlazado, ejecuta ese control desde el clon principal.

```sh
docker run --rm --network none -v "$PWD:/src:ro" zricethezav/gitleaks:v8.24.3 git --redact --no-banner --gitleaks-ignore-path /src/.gitleaksignore /src
docker compose run --rm --no-deps -T web composer audit --locked
docker compose run --rm -T node bun audit --audit-level=high
just scan-images
```

La CI usa el npm del ejecutor de GitHub para revisar el bloqueo completo con `npm audit --package-lock-only --ignore-scripts --audit-level=high`. La comprobación local con Bun cubre las dependencias que resuelve para la plataforma local.

</details>

La [auditoría integral](docs/auditoria/README.md) incluye el [alcance de la revisión](openspec/changes/auditoria-integral-tayka-grc/proposal.md), los [hallazgos de seguridad](docs/auditoria/seguridad.md) y las [evidencias y comprobaciones pendientes de OWASP Top 10, MITRE ATT&CK y CIS Controls](openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md).
