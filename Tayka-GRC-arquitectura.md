# Tayka GRC · Arquitectura del sistema

**20 de diciembre de 2026** · Diseño técnico acordado · Documento para desarrollo y operación

Tayka GRC es un **monolito modular en Laravel y PHP**. Cada organización opera su propia instalación y un único sistema de gestión de seguridad de la información (SGSI).

Este diseño cubre las **28 funciones** del [alcance funcional](./GRC-alcance-funcional.md), sus procesos transversales y las consultas delegadas de la función 29. El orden de construcción responde a dependencias técnicas y conserva el alcance completo.

> **Criterio central.** Los roles se asignan para toda la organización. La empresa que contrata a una persona y la filial que aporta una evidencia son datos del negocio. Ninguno de esos vínculos cambia por sí solo el rol del usuario.

[Topología](#1-topología) · [Módulos](#2-módulos-y-responsabilidades) · [Código](#3-organización-del-código) · [Accesos](#4-identidad-y-accesos) · [Datos](#5-datos-y-evidencias) · [Procesos](#6-procesos-en-segundo-plano) · [Calidad](#7-calidad-y-entrega) · [Pendientes](#8-decisiones-abiertas)

La [configuración de Empresas](docs/alcance-grupo.md) admite una sola identidad corporativa opcional por instalación. `corporate_groups` conserva la revisión incluso si se desactiva. Las altas y cambios del directorio comprueban en transacción que los nombres de grupo y empresa sean distintos. Las declaraciones guardan el nombre del momento y sus sociedades para trazabilidad. La navegación usa `auth.corporateName` para el contexto corporativo de las consultas. El alta documental usa `auth.sgsiGroup` únicamente con custodia central. El servidor resuelve la empresa de registro configurada y comprueba los permisos. La navegación de auditoría restringida omite ambas identidades. Cada versión común conserva el nombre del grupo que tenía al guardarse. Los enlaces acotados y los permisos por empresa siguen vigentes.

Las [funciones se gestionan desde el cargo](docs/continuidad-cargos.md). El texto libre del puesto se conserva junto a la descripción breve. Las actividades reutilizables del SGSI se vinculan de forma opcional. La asignación conserva el trabajo de la persona durante su período y sus permisos se administran por separado.

## 1. Topología

Docker Compose coordina los servicios de la instalación. La aplicación web, los procesos que ejecutan trabajos y el programador de tareas comparten el código de Laravel y se ejecutan en contenedores separados. La aplicación y los trabajadores comparten el almacenamiento privado de los documentos.

```mermaid
flowchart TD
    UI["Vue 3 y TypeScript"] -->|Inertia| WEB["Laravel web"]
    WEB --> DB[("PostgreSQL")]
    WEB --> CACHE[("Redis de caché")]
    WEB --> QUEUE[("Redis de colas")]
    SCHED["Laravel Scheduler"] --> QUEUE
    SCHED --> DB
    QUEUE --> WORK["Workers de Horizon"]
    WORK --> DB
    WORK --> STORE["Almacenamiento privado"]
    WEB --> STORE
```

Las flechas muestran los principales flujos de datos. Los workers consultan Redis para recoger trabajos. Los procesos que acceden a los archivos privados lo hacen a través de la aplicación y bajo las reglas del mismo SGSI.

| Servicio | Responsabilidad | Criterio operativo |
| --- | --- | --- |
| Aplicación web | Servir la interfaz, autenticar y ejecutar casos de uso | Laravel conserva rutas, sesiones y autorización. Inertia entrega los datos a Vue sin mantener otra API REST para la interfaz. |
| PostgreSQL | Guardar el estado de negocio y su historial | Conservar registros, versiones, relaciones, decisiones y bitácora en almacenamiento persistente. |
| Redis de caché | Acelerar consultas repetidas | Poder vaciarlo y reconstruirlo sin alterar permisos, registros ni trabajos. |
| Redis de colas | Mantener trabajos pendientes | Aislarlo de la caché. Configurar persistencia y evitar la expulsión de trabajos por presión de memoria. |
| Laravel Horizon | Administrar los workers y supervisar el procesamiento | Restringir el panel a operadores autorizados. Vigilar esperas, duración, reintentos y fallos. |
| Laravel Scheduler | Programar verificaciones, vencimientos y recordatorios | Evitar ejecuciones duplicadas y delegar procesos largos en las colas. |
| Herramientas de frontend | Compilar y probar Vue y TypeScript | Ejecutar Node y las herramientas de construcción dentro de contenedores. El empaquetado final se definirá al elegir el despliegue. |

**Interfaz.** Vue 3, TypeScript e Inertia forman la base. PrimeVue Community aporta tablas, filtros y formularios. Chart.js genera los radares por control y los gráficos del panel ejecutivo. Cada organización que desarrolle una derivación deberá comprobar su elegibilidad para PrimeVue y gestionar su propia licencia. La clave de desarrollo queda fuera del repositorio.

**Apariencia por cuenta.** La preferencia se guarda en `users.theme` y se comparte por Inertia con el titular. El valor inicial `system` sigue `prefers-color-scheme` en cada dispositivo. Blade resuelve la apariencia antes de cargar los estilos y Vue sincroniza la cabecera, el perfil y los gráficos sin remontar el módulo. La guía de diseño mantiene su propio selector de comparación.

## 2. Módulos y responsabilidades

La tabla agrupa las funciones por los datos que mantienen. Los números remiten al documento funcional. Los módulos comparten el mismo despliegue y la misma base de datos.

| Módulo | Funciones | Responsabilidad |
| --- | --- | --- |
| Identidad y organización | 01, 10, 12, 15 | Separar personas y cuentas. Mantener estructura, asignaciones, RACI, accesos y sus vigencias. La gestión operativa de turnos (11) queda en cada área. Se preservan las referencias históricas y la bitácora. |
| Inventarios y dependencias | 02, 03, 04, 14 | Relacionar activos, proveedores, clientes, servicios e integraciones. Permitir recorrer dependencias y rastrear impactos. |
| Marcos, alcance y cumplimiento | 05, 06, 07, 08, 09, 13, 19, 20, 21 | Versionar catálogos, definir aplicabilidad, mantener obligaciones y correspondencias, calcular madurez y cobertura. |
| Riesgos y acciones | 16, 17, 27 | Conservar evaluaciones históricas, simulaciones, tratamiento y acciones compartidas entre distintos orígenes. |
| Debida diligencia | 18 | Comparar cuestionarios, revisar respuestas y preparar entregas autorizadas con trazabilidad por destinatario. |
| Documentos y evidencias | 22, 23, 24 | Gestionar versiones, aprobaciones, solicitudes, prórrogas, verificación y lectura de políticas. |
| Incidentes y auditorías | 25, 26 | Registrar incidentes, hallazgos y no conformidades, vinculándolos con riesgos, evidencias y acciones. |
| Dirección | 28 | Consultar indicadores con filtros y abrir los registros que sustentan cada resultado, respetando el acceso concedido. |

**Procesos transversales.** El comité vincula sesiones, votos, suplencias, actas y acuerdos con los registros que los originaron. La bandeja interna, el buscador, las comunicaciones, las importaciones y exportaciones de Excel y la bitácora se reutilizan entre módulos. Las notas privadas del oficial quedan fuera de los canales compartidos.

**Regla de integración.** Una acción procedente de un hallazgo puede existir antes de asociarse a un riesgo. Al vincularla a dos riesgos, se conserva una única acción con un responsable, un plazo y sus evidencias. Cada riesgo conserva por separado la evaluación del efecto de esa acción.

## 3. Organización del código

El primer directorio bajo `app/` identifica el módulo de negocio. Dentro de él, las clases se agrupan por responsabilidad y solo se crean las carpetas necesarias. Composer resuelve el espacio de nombres `App` desde `app/` según PSR-4. Por ejemplo, `App\Risk\Data\AssessmentData` y `App\Compliance\Data\AssessmentData` son entradas distintas, cada una con sus propias reglas de validación.

| Directorio del módulo | Responsabilidad | Ejemplo en Tayka GRC |
| --- | --- | --- |
| `Http/Controllers` | Identificar al actor y responder a la solicitud | Mostrar la ficha del ciclo mediante Inertia. |
| `Http/Middleware` | Comprobar condiciones de acceso antes del controlador | Validar la conexión MCP. |
| `Data` | Tipar y validar entradas con DTO de Spatie Laravel Data | Recibir la decisión y el comentario de revisión. |
| `Policies` | Evaluar permisos sobre una acción y un recurso | Comprobar la segregación de funciones del revisor. |
| `Actions` | Ejecutar un caso de uso y coordinar su transacción | Aprobar una evidencia y registrar la decisión. |
| `Services` | Compartir reglas de negocio entre casos de uso | Calcular la puntuación de un riesgo. |
| `Models` | Definir relaciones, conversiones y filtros reutilizables en Eloquent | Relacionar un ciclo con sus escenarios. |
| `Queries` | Consultar varias relaciones o agregar resultados | Obtener el avance de una evaluación. |
| `Console/Commands` | Exponer operaciones mediante Artisan | Importar el catálogo ISO. |

El controlador obtiene el actor de la sesión, valida la entrada y devuelve la respuesta. La lectura completa de una pantalla se delega en una consulta del módulo. Cuando se modifica un registro, una acción coordina la autorización, la transacción y la bitácora. Los eventos, escuchas y trabajos en cola ejecutan efectos derivados, como avisar al responsable después de confirmar una revisión.

Para obtener registros de dominio se usan modelos, relaciones y filtros de Eloquent. Las consultas que agregan resultados o combinan tablas pueden usar Query Builder dentro de `Queries`. Los bloqueos y las escrituras atómicas se mantienen junto a la transacción que los necesita. El controlador recibe un resultado listo para entregar.

La [prueba de arquitectura HTTP](tests/Unit/ControllerArchitectureTest.php) analiza el código de los controladores y middleware. Indica el archivo y la línea cuando detecta llamadas estáticas a `DB` o modelos Eloquent y operaciones de persistencia como `refresh` o `lockForUpdate`. Al revisar un cambio, comprueba también que el controlador recibe los datos ya seleccionados y que la consulta mantiene los filtros de autorización.

El módulo `Mcp` conserva el submódulo `OAuth` y separa los servidores de las herramientas. Los proveedores de Laravel permanecen en `app/Providers`. Dos nombres completos se mantienen por compatibilidad con los datos persistidos. Las asignaciones de roles identifican al usuario por `App\Models\User` y los avisos pendientes de entrega llevan la clase serializada `App\Support\DeliverNotice`.

Para compartir contratos con Vue se prevé generar tipos de TypeScript a partir de los DTO de salida mediante Spatie TypeScript Transformer. Cada salida identifica expresamente los campos visibles para el destinatario.

### Páginas y pruebas

En `resources/js/Pages`, Inertia resuelve las vistas de la raíz y las de primer nivel de cada módulo. Los componentes internos y las utilidades específicas se agrupan debajo por función. Por ejemplo, [Controls.vue](resources/js/Pages/Compliance/Controls.vue) sigue siendo la página `Compliance/Controls`. La vista delega la matriz en [Legal/LegalMatrix.vue](resources/js/Pages/Compliance/Legal/LegalMatrix.vue) y la consulta de madurez en [Maturity/Maturity.vue](resources/js/Pages/Compliance/Maturity/Maturity.vue). Los componentes comunes del sistema de diseño permanecen en `resources/js/Design`.

Al añadir una página, actualiza el [inventario de entradas de Inertia](tests/frontend/inertia-pages.test.ts). Para las clases PHP, la [prueba de estructura](tests/Unit/ModuleStructureTest.php) comprueba la carga por PSR-4 y la ubicación de los tipos principales. Las pruebas de aceptación se agrupan en `tests/Feature/<Módulo>`. Las de diseño y preparación general de datos se mantienen en la raíz de esa carpeta.

### Cómo seguir una petición de Controles

En [routes/compliance.php](routes/compliance.php), `GET /controles` lleva a [ControlController::index](app/Compliance/Http/Controllers/ControlController.php). El método valida los [filtros](app/Compliance/Data/ControlFiltersData.php), pide los datos a [ControlPageQuery::read](app/Compliance/Queries/ControlPageQuery.php), registra la lectura y responde con Inertia. Para investigar un dato de la pantalla, conviene buscar la clave de la respuesta en esa consulta y seguir el método que la calcula.

| Pregunta | Dónde mirar | Qué comprobar |
|---|---|---|
| ¿Por qué cambia la cobertura? | [Coverage](app/Compliance/Queries/Coverage.php) y [CoverageProjection](app/Compliance/Queries/CoverageProjection.php) | Una empresa cuenta una vez al completar todos los servicios aplicables. Filtrar el detalle conserva el total del grupo. |
| ¿Qué cuenta Estado de controles? | [EvidenceRequestQuery::summaryByDecision](app/Compliance/Queries/EvidenceRequestQuery.php) | Cada solicitud visible cuyo período ya empezó cuenta una vez. Para figurar como respaldada debe tener una versión aprobada, vigente y vinculada a ese alcance en la fecha de corte. La verificación exige además cubrir el período en todos los alcances aplicables. |
| ¿Cómo se comparte el trabajo entre Controles y Evidencias? | [EvidencePageQuery::work](app/Compliance/Queries/EvidencePageQuery.php) y [ControlPageQuery](app/Compliance/Queries/ControlPageQuery.php) | La ficha limita las solicitudes a las decisiones visibles. Ambas vistas usan los mismos formularios, las mismas operaciones y las mismas reglas por cuenta. Mi trabajo enlaza a la solicitud por su identificador. |
| ¿El usuario puede editar la celda? | [ControlMatrixQuery](app/Compliance/Queries/ControlMatrixQuery.php) y [AssessControl](app/Compliance/Actions/AssessControl.php) | La pantalla refleja el período y el permiso. La acción vuelve a comprobarlos al guardar. |
| ¿De dónde vienen los acuerdos? | [ResolvedTopicQuery](app/Risk/Queries/ResolvedTopicQuery.php) | Se consultan juntos por control y se separan las acciones por empresa y permiso. |
| ¿Por qué falta una referencia? | [ControlDocumentQuery](app/Compliance/Queries/ControlDocumentQuery.php) y [DocumentPolicy](app/Compliance/Policies/DocumentPolicy.php) | Una referencia histórica se oculta si el usuario perdió el acceso a la versión. |
| ¿Qué impide editar una medida? | [ControlMeasureQuery](app/Compliance/Queries/ControlMeasureQuery.php) | La edición exige que la medida esté sin pruebas y que todas sus aplicaciones sean vigentes, visibles y autorizadas. |
| ¿Qué se comparte al vincular una medida y qué conserva la evaluación? | [ManageControlMeasures::link](app/Compliance/Actions/ManageControlMeasures.php) y [AssessControl](app/Compliance/Actions/AssessControl.php) | Se validan el destino y todos los orígenes aplicables y vigentes, incluso fuera del filtro. El nuevo vínculo comparte el procedimiento con otra decisión y guarda su fecha en `control_measure_decisions.linked_at`, sin copiar pruebas ni resultados. La evaluación guarda en `control_assessments.measure` los nombres de las medidas vinculadas al evaluar y conserva intactos los textos de evaluaciones anteriores. |

Las [pruebas de cumplimiento](tests/Feature/Compliance/ComplianceTest.php) cubren los filtros, la visibilidad de referencias y el número de consultas de acuerdos. Las [pruebas de medidas](tests/Feature/Compliance/ControlMeasuresTest.php) cubren las revisiones, los permisos por empresa y las fechas de corte.

### Cómo seguir una petición compartida

- **Sesión y segundo factor.** [SessionAccess](app/Identity/Services/SessionAccess.php) comprueba la versión y la vigencia de la sesión. La verificación de Fortify ocurre dentro de la transacción que bloquea la cuenta. Las [pruebas de autenticación](tests/Feature/Identity/AuthenticationTest.php) ejercitan estos límites.
- **Navegación.** [HandleInertiaRequests](app/Http/Middleware/HandleInertiaRequests.php) comparte con Inertia el resultado de [NavigationQuery](app/Workspace/Queries/NavigationQuery.php). La navegación y [AccessPolicy](app/Identity/Policies/AccessPolicy.php) usan el mismo filtro de [permisos vigentes](app/Identity/Models/PrivilegeRequest.php). Cada destino comprueba sus permisos por separado, incluso con una URL directa. Véanse las [pruebas de acceso al inventario](tests/Feature/Workspace/InventoryAccessTest.php).
- **Procesos programados.** El [comando de recordatorios](routes/workspace-console.php) llama directamente a [ManageCommunications](app/Workspace/Actions/ManageCommunications.php). Un proceso que necesite ejecutar la misma operación puede reutilizar la acción sin construir una petición HTTP.

### Flujo de referencia · Creación de un ciclo en `App\Risk`

1. En `routes/risk.php`, `POST /riesgos/ciclos` llega a `Http\Controllers\RiskCycleController::store`. El controlador obtiene al actor de la sesión y valida la entrada con `Data\RiskCycleData`.
2. `Actions\ManageRiskCycle::create` verifica permisos, empresa y método, crea el modelo `Models\RiskCycle`, vincula los escenarios y registra la operación en una transacción.
3. El controlador redirige a `GET /riesgos/ciclos/{id}`. El método `show` usa `Queries\RiskCycleQuery::detail` para comprobar el acceso y devolver el estado actual o el cierre histórico.

### Flujo de referencia · Revisión de evidencia

1. El controlador identifica al usuario y construye el DTO. Para cualquier otra entrada, como Artisan o un proceso programado, se identifica al actor o proceso y su ámbito de actuación.
2. La Action consulta la Policy y comprueba el estado vigente de la solicitud. La regla de segregación impide por defecto que quien presenta la evidencia también la apruebe, incluso durante una suplencia.
3. La Action registra en una misma transacción de PostgreSQL la resolución, la versión revisada y la entrada de auditoría. Cada evidencia recibe su propio resultado.
4. Después de confirmar la transacción, se despachan los avisos. Un fallo de notificación permite reintentar el envío sin repetir la aprobación.
5. La matriz vuelve a consultar implementación y verificación por separado. El sistema conserva la evaluación de riesgo hasta que se realice una nueva.

La interfaz web, los comandos y las tareas programadas reutilizan los mismos casos de uso y controles. El servidor MCP reutiliza las políticas y consultas del dominio para devolver proyecciones de lectura.

## 4. Identidad y accesos

**Autenticación local.** Laravel Fortify gestiona el acceso. Todos los usuarios deben configurar un segundo factor TOTP antes de acceder al sistema en su primer ingreso. Se prevén códigos de recuperación de un solo uso y un restablecimiento administrativo auditado si se pierden ambos mecanismos. La autenticación funciona sin SSO ni proveedores externos.

**Cambio de autenticador.** El [perfil](docs/operacion.md#perfil-y-notificaciones) exige contraseña y un segundo factor vigente. Fortify genera un secreto nuevo, que permanece cifrado en la sesión durante diez minutos como máximo de validez. La confirmación verifica el código nuevo, bloquea la cuenta y sustituye el secreto y los códigos de recuperación en la misma transacción que revoca las otras sesiones, registra la operación y deja el aviso en la bandeja de salida. Las respuestas JSON privadas quedan fuera del historial de Inertia. El segundo factor sigue siendo obligatorio.

**Autorización.** Spatie Laravel Permission administra roles y permisos organizacionales. Laravel Policies aplica las condiciones de cada operación sobre su recurso, como la vigencia de una delegación, el alcance autorizado de una auditoría o la autoría de una evidencia. Las consultas y exportaciones aplican los mismos límites. Un filtro por empresa nunca concede privilegios.

| Actor | Facultades y límites |
| --- | --- |
| Superadministrador de arranque | Habilita al primer OSI si no existe uno activo. Se desactiva al finalizar. Su recuperación mediante Artisan es excepcional, temporal y auditada. |
| Administrador técnico | Gestiona el soporte de cuentas y parámetros técnicos. El cargo no concede acceso implícito a riesgos, documentos o evidencias. Tampoco permite elevar sus propios permisos. |
| Oficial de Seguridad de la Información | Administra el GRC y aprueba permisos funcionales. El sistema aplica las decisiones y registra su resultado. |
| Comité existente | Aprueba los cambios de privilegios del propio oficial. La suplencia de emergencia requiere unanimidad conforme al alcance funcional. |
| Auditor externo de certificación | Dispone de una cuenta individual de lectura durante el período autorizado y para los registros incluidos en la auditoría. |

**Ciclo de vida.** La desvinculación revoca todas las sesiones, asignaciones temporales y suplencias en el grupo. Se mantienen la identidad histórica y la autoría. Un traslado entre empresas conserva la cuenta y exige revisar las asignaciones que cambien. Una aprobación externa de acceso sigue pendiente de verificación hasta comprobar la concesión efectiva.

### Perfiles, versiones y asignaciones

El [catálogo](resources/rbac.csv) identifica cada operación, ámbito y condición. El OSI (P01, rol interno `oficial`) mantiene el SGSI y es el único que crea, duplica, publica y retira perfiles e inicia su asignación ordinaria. El técnico no elige roles al crear cuentas. El comité decide los cambios protegidos sin heredar las facultades del oficial.

Las plantillas Dirección (P02), Responsable de controles (P03), Gestor de riesgos (P04) y Responsable de acciones (P05) se instalan sin titulares. El auditor (P06) requiere una designación temporal sobre un expediente concreto. Toda entrada de auditor se limita a las fuentes liberadas. El cierre o fin de la designación bloquea la lectura externa.

1. El servidor obtiene la cuenta de la sesión. `AccessPolicy` valida acción y familia. `Permissions` consulta las fuentes vigentes, incluyendo requisitos y cortes por reemplazo. El [mapa de entradas](tests/Support/AccessBoundaries.php) vincula controladores, herramientas y trabajos a su control de acceso.
2. Un permiso global (G) se aplica a todas las empresas actuales y futuras, uno de empresa (E) a esa empresa y uno de registro (R) al tipo, empresa e identificador correspondientes. `Scope` restringe conjuntos antes de contar y paginar. La política específica comprueba la acción sobre el objeto, su estado y las incompatibilidades. La descarga y la ejecución diferida vuelven a evaluar la autorización.
3. Publicar fija una lista de códigos. Sustituir una asignación solo corta la anterior cuando entra en vigor la nueva. Así, al quitar P04 a un titular de P02 y P04 que conserva además una consulta individual de riesgos, permanecen el panel y esa consulta, con sus propios límites. La consulta no le permite evaluar.
4. La compatibilidad histórica se acota a los pares definidos en `AccessPolicy::actionsFor` y sus familias explícitas. Se mantiene la acción exacta y el alcance autorizado de la gestión anterior, con controles adicionales por tipo de inventario y bitácora global. Las concesiones nuevas fijan versión o código de operación. Se rechazan códigos desconocidos. El OSI revisa las solicitudes pendientes de soporte y resuelve incompatibilidades antes de designar auditores.

## 5. Datos y evidencias

PostgreSQL conserva los datos estructurados y sus relaciones. El [disco privado](config/filesystems.php) conserva los archivos. La [configuración local](.env.example) usa `PRIVATE_DISK=local` y los guarda en `storage/app/private`. El [ensayo de restauración](docs/operacion.md#ensayo-de-respaldo-y-restauración) comprueba ambos componentes. Para producción se prevé un bucket privado y queda pendiente elegir proveedor.

| Registro en PostgreSQL | Información que debe poder reconstruirse |
| --- | --- |
| Control y aplicabilidad | Identidad corporativa, edición del marco, entidades incluidas, exclusiones justificadas y período. |
| Implementación y verificación | Estado informado por filial y evidencias suficientes para el alcance y la fecha consultados. |
| Evaluación de riesgo | Escala, fecha, responsable, justificación, controles y versiones de respaldo consideradas. Los escenarios proyectados permanecen en borradores aislados. |
| Documento y versión | Identificador del objeto, versión, tamaño, tipo de archivo, huella SHA-256, autor, vigencia y relación con las evaluaciones. |
| Auditoría | Actor, operación, objeto, fecha, resultado y cambios pertinentes. Incluye consultas sensibles, descargas, exportaciones y cambios de permisos. |

**Versionado.** Una corrección crea una nueva versión. El documento que sustentó una decisión anterior sigue enlazado a esa decisión. La descarga requiere autorización vigente. Se protege el contenido en tránsito y en reposo y se comprueba su integridad mediante la huella registrada.

**Consistencia entre PostgreSQL y el bucket.** Como diseño de implementación, se propone registrar la carga como pendiente, verificar el objeto y su huella y, a continuación, confirmar la versión en PostgreSQL junto con la bitácora. Una tarea de conciliación detectaría cargas incompletas u objetos sin referencia. Solo las versiones confirmadas pueden respaldar una evaluación.

### Ejemplo de cálculo corporativo

Un control aplica a cinco filiales. El usuario filtra la pantalla para ver únicamente México. El indicador corporativo mantiene las cinco filiales en el denominador y el detalle respeta los permisos del usuario.

| Situación | Implementación corporativa | Verificación corporativa |
| --- | --- | --- |
| Cuatro filiales implementaron el control | 80 %, en proceso | Pendiente |
| Las cinco lo implementaron y cuentan con respaldo suficiente | 100 %, implementado | Verificada |
| Vence el último respaldo suficiente de México | 100 %, implementado | Pendiente |

El vencimiento conserva el valor y la fecha del último riesgo residual evaluado. Una nueva evaluación podrá cambiarlo.

## 6. Procesos en segundo plano

**Laravel Queues con Redis y Horizon** ejecuta los trabajos diferidos. Laravel Scheduler programa las tareas recurrentes. Laravel Notifications alimenta la bandeja interna con avisos persistidos en PostgreSQL, sin requerir un servidor de correo.

| Proceso | Ejecución prevista | Resultado ante un reintento |
| --- | --- | --- |
| Revisión de vigencias | Detectar respaldos vencidos y recalcular la suficiencia por control, período y filial | Mantener un aviso por vencimiento y destinatario. |
| Solicitudes periódicas | Crear una tarea por período y responsable con las evidencias requeridas | Conservar la tarea existente y sus resoluciones parciales. |
| Importación Excel | Preparar vista previa, validar filas y aplicar los cambios seleccionados | Reconocer la carga y las filas procesadas. La reversión respeta cambios posteriores. |
| Exportaciones y paquetes | Generar reportes y archivos con los campos autorizados | Revalidar el acceso al descargar. La generación de un ZIP conserva el envío como pendiente de confirmación. |

Las condiciones de acceso temporal se comprueban en cada operación, aunque se retrase el trabajo que formaliza el vencimiento. Los avisos de atraso llegan al oficial, que decide si corresponde escalar.

### Registro técnico e investigación

El servidor genera una correlación por solicitud y por tarea. El rol de conexión y la cuenta de la sesión son identidades distintas. El servicio de contexto fija los datos de sesión en la conexión de escritura y los limpia al terminar. Los disparadores de PostgreSQL registran las mutaciones en la misma transacción y limitan las diferencias a campos permitidos. La bitácora funcional conserva el motivo de negocio. El evento de petición deja constancia del resultado HTTP y puede existir aunque una transacción se revierta.

La consulta de `system_events` requiere lectura corporativa de bitácora. El servidor limita el detalle de campos al OSI. El historial enlaza eventos y permite cotejar su cabecera con un comprobante externo. La [guía de operación](docs/auditoria/integridad-eventos.md) documenta los límites de atribución, el despliegue y decisiones abiertas sobre retención, tiempo de referencia, custodia y alertas.

## 7. Calidad y entrega

GitHub Actions coordinará las verificaciones del repositorio. La revisión de seguridad asistida por IA se ejecutará bajo demanda y se mantendrá separada del conector de consultas.

| Área | Herramientas acordadas | Casos representativos |
| --- | --- | --- |
| PHP | Pest, Laravel Pint y Larastan | Reglas de negocio, autorización, transacciones y análisis estático. |
| Frontend | Vitest y Playwright | Filtros, formularios, matrices, radares y flujos completos con distintos permisos. |
| Dependencias y secretos | Dependabot y Gitleaks | Cambios de dependencias, alertas y detección de secretos en el código. |

### Pruebas de aceptación transversales

- Un cambio de empresa contratante conserva el rol organizacional. La baja laboral revoca el acceso al grupo completo.
- El administrador técnico no puede concederse permisos ni abrir documentos por el solo hecho de administrar el sistema.
- Un suplente que presentó una evidencia tampoco puede aprobarla cuando rige la segregación. Si se observan dos de diez evidencias, las otras ocho conservan su aprobación.
- Un fallo al guardar la bitácora revierte la operación crítica. Un reintento del aviso no repite la operación.
- Una política aprobada hoy y vigente el mes siguiente inicia el plazo de lectura cuando el destinatario ya puede acceder a la versión publicada y vigente.
- Vaciar la caché deja intactos los trabajos pendientes. Una exportación solicitada antes del vencimiento del permiso se bloquea si el acceso ya caducó al descargarla.

### Orden técnico de construcción propuesto

1. Preparar los contenedores, las migraciones, las pruebas automatizadas y las convenciones de desarrollo.
2. Establecer organización, cuentas, permisos, auditoría y almacenamiento versionado. Incorporar colas, programador y bandeja.
3. Implementar inventarios, dependencias, marcos, alcance, controles, documentos y revisión de evidencias.
4. Conectar riesgos, tratamiento, incidentes, auditorías, debida diligencia, comité, suplencias y comunicaciones. Incorporar los intercambios Excel en sus respectivos módulos.
5. Consolidar indicadores ejecutivos y comprobar los flujos entre módulos, la recuperación y el despliegue.

## 8. Decisiones abiertas

| Tema | Qué falta concretar |
| --- | --- |
| Infraestructura | Proveedor de nube, ambientes, red, gestión de secretos, despliegue, reversión y monitoreo. El uso de contenedores y Docker Compose ya está acordado. |
| Continuidad | Retención, frecuencia de respaldo, tiempos de recuperación y prueba de restauración conjunta de base de datos y objetos. |
| Operación | Capacidad de workers, reintentos y alertas por cola. Procedimiento de custodia y caducidad de la recuperación de emergencia. |
| Desarrollo | Fijar versiones compatibles, plasmar las convenciones acordadas en `AGENTS.md` y configurar el pipeline. |
| Alcance funcional | Definir si los cambios de composición del grupo deben iniciar una revisión de obligaciones previas, decidir qué funciones históricas incorporar al perfil de cada cargo y resolver el voto del candidato a suplente cuando se presente el caso. |

**Función 29.** El [conector de consultas](docs/conector-mcp.md) usa Laravel MCP sobre HTTP y Laravel Passport con clientes confidenciales preinscritos, código de autorización y PKCE S256. Fortify protege la sesión de consentimiento. Cada petición de ChatGPT o Claude requiere un token Bearer y una conexión vigente para el mismo usuario, cliente y recurso. Los permisos se resuelven en las políticas del dominio. La integración viene desactivada y Tayka GRC funciona sin los asistentes. Quedan pendientes la política de tratamiento de datos por proveedor, el seguimiento de costos y la revisión previa a cualquier envío de contenido o incorporación de evidencias.

---

**Referencias técnicas** · [Laravel y Eloquent](https://laravel.com/php/docs/13.x/eloquent) · [Fortify](https://laravel.com/php/docs/fortify) · [Spatie Permission](https://spatie.be/docs/laravel-permission/v8/introduction) · [Spatie Laravel Data](https://spatie.be/docs/laravel-data/v4/advanced-usage/use-with-inertia) · [Inertia](https://laravel.com/inertia) · [Licencia de PrimeVue](https://primeui.dev/licenses/community) · [Horizon](https://laravel.com/php/docs/13.x/horizon) · [Laravel MCP](https://laravel.com/php/docs/13.x/mcp)
