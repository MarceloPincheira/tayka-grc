# Validación de seguridad de Tayka GRC

## Alcance de la revisión del 20 de diciembre de 2026

Se revisó la aplicación en desarrollo del cambio `desarrollo-completo-tayka-grc`, en Docker Compose local con PHP 8.4.29, Laravel 13.48.0 y PostgreSQL 17.12. Las [reglas de seguridad](specs/seguridad-aplicacion/spec.md) y las [tareas 14.1 a 14.6](tasks.md) delimitan esta revisión. Los resultados corresponden a datos de prueba en una base aislada, archivos privados simulados y pruebas HTTP dentro del proceso de Laravel. En los casos de fallos de entrega se simuló la cola.

La ejecución local fue automatizada con Codex y las herramientas del proyecto. **Faltan la revisión de responsables, la identificación del artefacto de entrega y la comprobación del entorno de destino.** Los roles indicados más abajo son propuestas. Este registro no acredita certificación, aprobación de una entrega, aceptación de riesgos ni cobertura completa de los marcos.

| Comprobación | Resultado observado | Evidencia reproducible |
| --- | --- | --- |
| Funcionalidad y controles de aplicación | Pasaron 128 pruebas PHP con 3.359 aserciones sobre la revisión `92fced7`. | [Funcionalidad](../../../tests/Feature), [rutas y trazabilidad](../../../tests/Unit). Los botones y permisos se prueban además en navegador. |
| Cumplimiento e integridad | Se comprobó la separación de acceso entre lectores de certificación, personal interno y responsables de evidencia. También se simularon una carga interrumpida, pérdida y alteración de archivos. | [Documentos][docs], [integración][integrada] y [seguridad][seguridad]. |
| Autenticación y privacidad | Se verificó rotación de contraseña durante la activación del segundo factor, recuperación acotada, revocación y entrega autorizada. | [Identidad][autenticacion], [arranque](../../../tests/Feature/Identity/BootstrapRecoveryTest.php), [avisos](../../../tests/Feature/Support/NoticeVisibilityTest.php) y [alertas][pruebas-alertas]. |
| Producción simulada | La guía de diseño queda fuera del enrutador y el panel exige acceso. HTTP y cabeceras de proxy sin confianza fueron rechazados. | [Rutas][rutas] y [transporte][operacion]. La configuración TLS externa queda pendiente. |
| Análisis global | Larastan y Pint pasaron en contenedores. En el hook se generan los manifiestos de Laravel en el directorio temporal privado del contenedor. | [Configuración](../../../phpstan.neon.dist) y [hook][hook]. Sigue pendiente la ejecución remota. |

Con los [servicios locales](../../../README.md) operativos, ejecutar `sh bin/verify`. La ejecución completa terminó correctamente. Los [resultados de interfaz, navegador y recuperación](trazabilidad.md#verificación-local) corresponden al mismo conjunto de cambios. La huella SHA-256 de [SecurityTest.php][seguridad] en esta revisión es `07e129187751bca3bdf48567c869a4ce88c3d88706a890d9b4c699a78c8df31b`.

## Revisión complementaria de alertas del 20 de diciembre a las 06:38

En el mismo entorno local pasaron **7 pruebas de alertas con 99 aserciones**. Al ejecutarlas junto con [Operaciones][operacion] pasaron 14 pruebas y 157 aserciones. Estos casos están incluidos en el recuento global, por lo que no se suman al total. La huella SHA-256 de [SecurityAlertsTest.php][pruebas-alertas] fue `8c3f46dfda2d053c30a59de4bb85fe444b68e05e5c18be7df1eca3707212e65d`. Pint y Larastan pasaron en la implementación, la configuración, el comando y las pruebas de alertas.

```sh
docker compose exec -T -e TEST_TOKEN=compliance -e DB_DATABASE=tayka_test_compliance web vendor/bin/pest tests/Feature/Support/SecurityAlertsTest.php tests/Feature/Support/OperationsTest.php
docker compose exec -T web php artisan schedule:list
```

### Decisiones de configuración local

El [comando programado][programacion-alertas] `tayka:alertas-seguridad` figura en Laravel cada minuto, con exclusión de ejecuciones solapadas y ejecución en un único servidor. El [procesador de alertas][procesador-alertas] cuenta eventos confirmados en la bitácora en una consulta independiente de la operación de negocio. Se aplican dos grupos a toda la instalación. La [configuración][config-alertas] contiene las listas explícitas de eventos de cada grupo. Los siguientes valores iniciales quedan sujetos a revisión de operación.

| Variable | Valor inicial | Efecto |
| --- | --- | --- |
| `SECURITY_ALERTS_ENABLED` | `true` | Activa la evaluación de alertas. Desactivarla conserva la bitácora y la política de acceso. |
| `SECURITY_ALERTS_WINDOW_MINUTES` | `15` | Duración de cada intervalo fijo UTC de 1 a 1.440 minutos, con inicio incluido y fin excluido. |
| `SECURITY_DENIAL_THRESHOLD` | `5` | Umbral de intentos fallidos y denegaciones registradas de autenticación, sesión, privilegios y descargas protegidas. |
| `SECURITY_PRIVILEGE_THRESHOLD` | `1` | Umbral independiente para cambios de privilegios, lectores, suplencias, recuperación de arranque y restablecimiento del segundo factor. |

Se eligió un aviso por grupo, destinatario e intervalo para limitar duplicados. Se revisan el intervalo actual y el anterior para recoger operaciones tardías y reintentar registros fallidos. La duración y los umbrales se validan antes de evaluar el grupo. El aviso incluye categoría, umbral, duración, hora UTC y un enlace interno a `/bitacora`. El enlace exige autorización al abrirse. El procesador solo cuenta eventos y evita copiar nombres, identificadores de recursos, motivos o contenido de las operaciones.

Las [pruebas][pruebas-alertas] combinan una solicitud de elevación denegada, un evento simulado de descarga, una concesión y una revocación reales en la base de prueba. Verifican los límites de intervalo, el cambio de umbral y de lista de eventos, la desactivación de avisos, la exclusión de operaciones revertidas y la deduplicación al repetir el comando. Se comprueba la [visibilidad][visibilidad] al entregar y al leer. Al perder el rol de oficial desaparece el aviso de la bandeja y el panel. Un aviso aún en cola se descarta con un evento `notice.delivery.denied` si el receptor dejó de estar autorizado.

Si no hay un oficial habilitado o falla el registro del aviso, el comando devuelve un error genérico. Una prueba fuerza el fallo de un único destinatario, conserva la denegación y el evento de auditoría, entrega al segundo oficial y recupera el primer aviso sin repetir el segundo. Los avisos ya registrados usan el [mecanismo de reintento de la bandeja][operacion].

**Límites operativos.** Los umbrales cuentan eventos de los grupos configurados dentro de cada intervalo, sin correlación por persona o entre intervalos. Una interrupción que supere el intervalo anterior puede dejar registros históricos sin aviso. Una reactivación puede incluir eventos ocurridos durante la pausa dentro de los dos intervalos evaluados. Quedan por confirmar los umbrales finales, la supervisión de errores del programador, la revisión de bitácora tras ausencias prolongadas y los tiempos de respuesta de los responsables.

## OWASP Top 10 de 2025

Se aplicaron las [diez categorías publicadas por OWASP](https://top10.owasp.org/2025/0x00_2025-Introduction/) a las rutas y procesos que se indican. La evidencia positiva se limita a los escenarios ensayados. La última columna identifica comprobaciones que siguen abiertas.

| Categoría | Resultado local y evidencia | Pendiente y rol propuesto |
| --- | --- | --- |
| A01 · Control de acceso | La [consulta del panel][integrada] restringe el detalle según filial y caducidad. [Búsqueda y notas][espacio] respetan el ámbito. [Excel][excel] vuelve a comprobar permisos con un enlace firmado válido. [Diligencia][diligencia] filtra el contenido del paquete. [Certificación][riesgos] limita lector y plazo. | Desarrollo y operación deben comprobar salidas de red y trazabilidad de rechazos en servicios externos configurados. |
| A02 · Configuración | Con producción simulada, [el arranque][seguridad] rechaza almacenamiento HTTP, desactiva la depuración, marca la cookie segura y genera enlaces HTTPS. [Horizon y la bitácora][operacion] deniegan el acceso sin privilegios. [La guía de diseño][rutas] queda fuera de las rutas. | Operación debe revisar permisos, secretos, interfaces expuestas, cabeceras, terminación TLS y configuración efectiva del despliegue. |
| A03 · Cadena de suministro | El inventario y las auditorías de dependencias se detallan abajo. La [configuración de CI][ci] usa el bloqueo de dependencias y limita el permiso de contenido a lectura. | Desarrollo y seguridad deben revisar alertas de imágenes, las acciones del repositorio y los resultados de CI del artefacto final. |
| A04 · Protección criptográfica | El [almacén de versiones][boveda] usa el cifrado de Laravel y coteja tamaño y SHA-256 tras la lectura. Las [pruebas][docs] verifican cifrado del objeto, rechazo de contenido alterado y control de descarga. El [caso de arranque][seguridad] exige HTTPS al configurar un endpoint privado. | Operación debe verificar certificados reales, cifrado de bases y copias, acceso a las claves, rotación y recuperación de objetos anteriores. |
| A05 · Inyección | Una [prueba de entrada y salida][seguridad] almacena comillas y signos de marcado como datos. La respuesta conserva el valor y evita el marcado literal. Descarta propiedades reservadas y rechaza un código de tipo incorrecto. [Excel][excel] rechaza fórmulas en Benchmarks y exporta valores como texto. | Desarrollo debe revisar consultas y salidas de cada nuevo formato, filtro o integración. |
| A06 · Diseño inseguro | [Evidencias][docs] impiden la autoaprobación incluso por suplencia, separan lectores internos de externos y revalidan a mitad de una carga simulada. [Comité][comite] conserva las decisiones pendientes cuando falta una regla de cómputo. | Seguridad y titulares funcionales deben revisar el modelo de amenazas, la concurrencia real y las decisiones pendientes antes de la entrega. |
| A07 · Autenticación | [Identidad][autenticacion] exige TOTP o recuperación de uso único, limita intentos, caduca desafíos y rechaza cuentas desactivadas. El restablecimiento invalida sesiones anteriores. La [baja global][organizacion] revoca accesos y conserva autoría. | Operación debe comprobar la custodia y recuperación de emergencia, los plazos efectivos y el cierre de sesiones en todos los nodos. |
| A08 · Integridad de software y datos | La [carga interrumpida][docs] queda pendiente sin acreditar el control. La [pérdida de un objeto][seguridad] impide su descarga. [Riesgos][riesgos] conserva la valoración histórica tras el vencimiento. [Excel][excel] protege cambios posteriores al revertir. | La comparación local de código fuente bloqueó el TAR alterado. Desarrollo y operación deben comprobar firma, procedencia e integridad del artefacto desplegado y demostrar el bloqueo de la promoción ante un rechazo. |
| A09 · Registro y alertas | Los casos de [cuenta desactivada][autenticacion], [privilegio denegado][permisos] y [descarga rechazada][docs] verifican eventos. [Operación][operacion] comprueba ocultación de credenciales anidadas. Dos conciliaciones de un archivo ausente dejan [un solo aviso y un evento][seguridad], sin la clave interna del objeto. Las [pruebas de alertas configurables][pruebas-alertas] comprueban umbrales, reintentos y revocación del receptor. | Seguridad y operación deben aprobar los umbrales, supervisar interrupciones y comprobar retención, protección y revisión de registros en destino. |
| A10 · Manejo de condiciones excepcionales | [Un fallo de escritura de bitácora][operacion] revierte el cambio. El reintento de un aviso conserva una sola aprobación y una entrega. [Carga interrumpida][docs] y [archivo ausente][seguridad] impiden confirmar o servir contenido inválido. | Operación debe simular indisponibilidad prolongada y recuperación de los servicios reales, revisar errores visibles y conservar diagnóstico restringido. |

## Modelo de amenazas y comprobaciones defensivas

La selección se basa en [MITRE ATT&CK Enterprise v20.1](https://attack.mitre.org/resources/versions/). Cada técnica orienta un escenario de defensa. Las pruebas locales verifican el comportamiento de la aplicación con datos controlados. No se realizaron intrusiones ni se probó la detección de una campaña real.

| Flujo, activo y límite de confianza | Amenaza y prevención | Detección y comprobación local | Pendiente y rol propuesto |
| --- | --- | --- | --- |
| Inicio de sesión desde navegador a aplicación. Credenciales, segundo factor y sesión. | [T1078 · Cuentas válidas](https://attack.mitre.org/techniques/T1078/). Una sesión anterior podría seguir dando acceso tras una baja. Se valida la cuenta y la versión de sesión en [cada petición protegida][sesiones]. | [Autenticación][autenticacion] verifica el registro de `login.disabled`, el desafío interrumpido y el rechazo de una sesión tras restablecer factores. | Seguridad debe confirmar los [umbrales configurados][config-alertas] y probar una revocación entre nodos. |
| Privilegios desde la cuenta solicitante hasta la decisión del oficial o comité. Permisos por ámbito y suplencias. | [T1098 · Manipulación de cuentas](https://attack.mitre.org/techniques/T1098/). Se separan solicitud, aprobación y verificación y se excluyen permisos internos de lectores de certificación. | [Permisos][permisos] comprueba `privilege.denied` y rechaza autoelevación. [Cumplimiento][docs] simula un cambio de autorización durante una carga. La [revalidación][participantes] precede al alta de lectores y solicitudes. La [prueba de alertas][pruebas-alertas] comprueba un aviso al oficial tras la concesión y revocación. | Seguridad y desarrollo deben evaluar la respuesta de los responsables y la concurrencia con sesiones independientes. |
| Documentos desde la carga, pasando por el almacenamiento privado, hasta el revisor. Versiones, historial y cobertura. | [T1565 · Manipulación de datos](https://attack.mitre.org/techniques/T1565/). Se verifica el contenido antes de aprobar y se conserva la referencia a la versión previa. | [Documentos][docs] comprueba rechazo de contenido alterado, revisión de una corrección y denegación de descarga vencida. [Integración][integrada] conserva la evaluación histórica. | Operación debe validar permisos del repositorio externo y controles ante cambios simultáneos del objeto y sus metadatos. |
| Conservación entre PostgreSQL, objetos y copias. Evidencia disponible para auditoría. | [T1070.004 · Eliminación de archivos](https://attack.mitre.org/techniques/T1070/004/). La supresión de evidencia puede ocultar actividad. Un objeto ausente queda fuera de las versiones vigentes tras la conciliación. | [Seguridad][seguridad] simula la desaparición de un objeto privado y verifica `version.damaged`, una sola alerta y descarga prohibida. El caso solo mide la detección de esa pérdida. | Operación debe ensayar restauración conjunta, aislamiento de copias y protección de registros frente a borrado. |
| Trabajos entre transacción de negocio, cola, consumidor y bandeja. Avisos y destinatarios. | [T1565 · Manipulación de datos](https://attack.mitre.org/techniques/T1565/). Se difiere el despacho hasta la confirmación y el [consumidor][entrega] recupera el aviso por identificador y bloquea la fila. | [Operación][operacion] verifica la entrega pendiente, el reintento, el aislamiento por persona y la exclusión configurada de tareas. Un fallo inducido deja una única aprobación y un aviso tras recuperarse. | Operación debe comprobar autenticación de Redis, alertas de errores repetidos, recuperación de trabajadores y exclusión entre servidores reales. |
| Enlaces y entradas desde usuarios hacia Tayka GRC, Slack y servicios externos. Destinos y datos compartidos. | [T1190 · Aplicación expuesta](https://attack.mitre.org/techniques/T1190/). Se restringen entradas y enlaces. Las referencias de Slack siguen sujetas a verificación de la aprobación. | [Comunicaciones][espacio] rechaza dominios ajenos y comprueba un recordatorio. [Bandeja][operacion] rechaza enlaces externos. [Permisos][permisos] conserva pendiente una aprobación de Slack. Las pruebas se ejecutaron sin conexión a Slack. | Operación y desarrollo deben comprobar el perímetro, la política de salida y el registro de rechazos al habilitar conexiones. |
| Construcción desde registros de paquetes y CI hasta la entrega. Dependencias y artefactos. | [T1195.001 · Dependencias y herramientas](https://attack.mitre.org/techniques/T1195/001/). Se fijan versiones en los archivos de bloqueo. La instalación de CI usa esos archivos. | Las auditorías locales de Composer y npm se registran abajo. Detectan avisos publicados dentro de su alcance. | Desarrollo y seguridad deben validar procedencia de artefactos, resultados de imágenes y gestión de alertas del repositorio. |

## Salvaguardas CIS Controls v8.1

Esta selección protege el desarrollo y la operación de Tayka GRC. El [catálogo de controles de las organizaciones usuarias](specs/marcos-cumplimiento/spec.md) tiene un alcance distinto. Se consultaron [CIS Controls v8.1](https://www.cisecurity.org/controls/v8-1), el [navegador de salvaguardas](https://www.cisecurity.org/controls/cis-controls-navigator/) y los [criterios de evaluación del control 16](https://cas8.docs.cisecurity.org/en/latest/source/Controls16/). Las seis salvaguardas se proponen por su relación directa con los flujos anteriores. Queda pendiente la decisión formal de aplicabilidad y excepciones en cada fila.

| Salvaguarda y alcance | Evidencia disponible | Pendiente y rol propuesto |
| --- | --- | --- |
| 16.1 · Desarrollo seguro de la aplicación | [Diseño del cambio](design.md), [requisitos de seguridad](specs/seguridad-aplicacion/spec.md), [trazabilidad funcional](trazabilidad.md), [control previo al commit][hook] y [verificación de CI][ci]. | Desarrollo debe confirmar el proceso, capacitación, responsables, periodicidad y revisión de cambios. |
| 16.2 · Recepción y tratamiento de vulnerabilidades | Auditorías locales de dependencias y [revisiones semanales configuradas][dependabot]. Es una contribución parcial a la detección. | Seguridad debe confirmar canal de recepción, clasificación, plazos, responsables y seguimiento hasta verificar la corrección o decidir una excepción. |
| 16.4 · Inventario de componentes externos | Los [paquetes PHP][php] y [paquetes de Node][node] incluyen versiones y procedencia. El [entorno de desarrollo][compose] identifica servicios e imágenes. | Desarrollo y operación deben identificar también imágenes finales, componentes del sistema operativo, origen, versiones desplegadas y responsable del inventario. |
| 16.8 · Separación de producción y pruebas | Las pruebas locales usan una base específica. [Compose][compose] separa la red y el almacenamiento de navegador. [Las rutas][rutas] y la [configuración simulada][seguridad] comprueban diferencias de producción. | Operación debe comprobar separación de identidades, redes, claves, depósitos y datos entre instalaciones. |
| 16.12 · Comprobaciones de código | Larastan dirigido y pruebas HTTP descritas arriba. El [script de verificación][verificar] integra análisis estático, pruebas de servidor, tipos, compilación y navegador. | Desarrollo debe vincular el resultado global de CI a cada entrega y decidir el alcance del análisis adicional de seguridad. |
| 16.14 · Modelado de amenazas | La matriz anterior identifica activos, límites de confianza, amenazas, prevención, detección y pruebas. | Seguridad y titulares de flujos deben registrar revisión, fecha y decisión al cambiar permisos, documentos, trabajos, dependencias o integraciones. |

## Dependencias, secretos y servicios

Resultados locales correspondientes al mismo corte del 20 de diciembre de 2026. Las huellas identifican los inventarios revisados. Los resultados de las auditorías pueden cambiar cuando se publiquen avisos.

| Alcance | Evidencia y resultado | Límite |
| --- | --- | --- |
| [composer.lock][php] | 123 paquetes de ejecución y 44 de desarrollo. SHA-256 `a0beb63403171a301be5524968935a77b93fbf6592dc16b76a1f393faad7d737`. El manifiesto pasó `composer validate --strict --no-check-publish`. La ejecución de `composer audit --locked` no comunicó avisos de seguridad. | Las bases de avisos no demuestran ausencia de vulnerabilidades. Repetir con el bloqueo de entrega. |
| [package-lock.json][node] | 163 entradas de paquetes aparte de la raíz. SHA-256 `0f1911d5baac674e7744c7bad8cbc4b6bee2a552614c3ce24a2c2ecfa89e1fe8`. La ejecución de `npm audit --audit-level=high` informó cero vulnerabilidades. | La notificación de una versión nueva del gestor es independiente del informe de vulnerabilidades. |
| Historial de secretos | Gitleaks 8.24.3 detectó siete coincidencias en seis líneas de pruebas hasta `afe0f97`. Se revisaron contraseñas sintéticas de identidad y una ruta ficticia de objeto, sin credenciales operativas. Las [seis excepciones por huella](../../../.gitleaksignore) están acotadas a commit, archivo, línea y regla. La revisión hasta `92fced7` no devolvió hallazgos adicionales. El [flujo de CI][ci] usa salida redactada y elimina el acceso de red del contenedor del escáner. | El corte excluye cambios posteriores. Repetir en la revisión de entrega y comprobar secretos inyectados y artefactos finales. |
| [Configuración local][compose] | El puerto web se publica en la interfaz local. PostgreSQL y las dos instancias Redis no publican puertos al anfitrión. Redis de cola activa persistencia y evita desalojo de mensajes. [Horizon][configuracion] exige cuenta habilitada, sesión vigente, rol técnico y segundo factor confirmado. | Se revisaron archivos de configuración y pruebas de acceso. Quedan pendientes la red de destino, autenticación de servicios, tolerancia a fallos y mediciones de capacidad. |
| Imágenes y distribución | Trivy analizó las cinco imágenes de [operación y pruebas](../../../docs/operacion.md#imágenes) el 20 de diciembre. Se reconstruyeron las imágenes y se repitió el análisis. No se detectaron avisos críticos en el último corte. Persisten [avisos altos](../../../docs/imagenes.csv). | No se atribuye a la auditoría de paquetes ningún resultado de análisis de imágenes. Contrastar la versión exacta con su informe antes de decidir la entrega. |

La [configuración de Dependabot][dependabot] prevé actualizaciones semanales para Composer, npm, GitHub Actions y Docker. La ejecución remota, sus avisos y las decisiones del repositorio quedan fuera de la observación local.

### A08 y procedencia del archivo de fuentes

El [verificador](../../../bin/verify-source) contrasta byte a byte el TAR de fuentes con un archivo regenerado desde la revisión indicada. [La prueba](../../../bin/test-source) usa el commit local y, en CI, comprueba que coincide con el evento de GitHub antes de verificar el TAR.

**Resultado local del 20 de diciembre de 2026.** En las revisiones `e126eec` y `92fced7`, la prueba aceptó el archivo original y rechazó una copia alterada con código de salida 1. Se revisarán por separado la confianza en la procedencia del código, la firma del artefacto de distribución y la promoción efectiva en el despliegue.

Véase también el [informe de operación e imágenes](../../../docs/operacion.md#imágenes) y su [inventario de hallazgos](../../../docs/imagenes.csv).

## Riesgos residuales y revisión de entrega

La siguiente tabla propone una forma de seguimiento. **No hay una excepción aprobada ni un responsable confirmado en este registro.** Cada decisión pendiente debe identificar alcance, persona, fecha, fundamento, acción y evidencia de nueva comprobación. Si se acepta un riesgo, se propone registrar también su vencimiento o fecha de revisión y las medidas compensatorias.

| Tareas | Riesgo abierto | Evidencia pendiente para decidir | Rol propuesto y decisión |
| --- | --- | --- | --- |
| 14.1 y 14.2 | Un cambio introduce acceso cruzado, altera una decisión o deja una alerta sin destinatario. | Revisión del modelo de amenazas, pruebas de concurrencia y aprobación de umbrales y seguimiento de avisos en destino. | Seguridad y responsables funcionales. Decisión pendiente. |
| 14.3 | Una salvaguarda queda sin aplicación, revisión o excepción documentada. | Acta de aplicabilidad por salvaguarda, responsables y motivos de las excepciones que se decidan. | Desarrollo, operación y seguridad. Decisión pendiente. |
| 14.4 | Un componente o artefacto de entrega difiere de lo revisado. | Identificador del artefacto, informes de imágenes y secretos del corte final, procedencia e integridad. Para cada aviso aplicable, registrar severidad, exposición, acción, plazo, decisión y nueva prueba. | Desarrollo y seguridad. Decisión pendiente. |
| 14.5 | Exposición de servicios, pérdida de objetos o interrupción de trabajadores. | Entorno y proveedor elegidos, revisión de redes y claves, simulación de fallo, conciliación y restauración conjunta con resultados medidos. | Operación. Decisión pendiente. |
| 14.6 | La versión se entrega con resultados desactualizados o riesgos sin revisar. | Asociar la revisión de responsables, la matriz, el informe de operación y las pruebas de CI a la misma versión de entrega. Registrar la decisión de promoción y los riesgos restantes. | Responsables de entrega y seguridad. Decisión pendiente. |

[autenticacion]: ../../../tests/Feature/Identity/AuthenticationTest.php
[permisos]: ../../../tests/Feature/Identity/PrivilegeTest.php
[organizacion]: ../../../tests/Feature/Identity/OrganizationTest.php
[espacio]: ../../../tests/Feature/Workspace/WorkspaceTest.php
[operacion]: ../../../tests/Feature/Support/OperationsTest.php
[seguridad]: ../../../tests/Feature/Compliance/SecurityTest.php
[docs]: ../../../tests/Feature/Compliance/ComplianceTest.php
[integrada]: ../../../tests/Feature/Compliance/IntegratedTest.php
[riesgos]: ../../../tests/Feature/Risk/RiskTest.php
[comite]: ../../../tests/Feature/Risk/CommitteeTest.php
[excel]: ../../../tests/Feature/Exchange/ExchangeTest.php
[diligencia]: ../../../tests/Feature/Diligence/QuestionnaireTest.php
[rutas]: ../../../tests/Unit/DesignRoutesTest.php
[boveda]: ../../../app/Compliance/Services/VersionVault.php
[participantes]: ../../../app/Compliance/Services/Participants.php
[sesiones]: ../../../app/Identity/Http/Middleware/EnsureAccess.php
[entrega]: ../../../app/Support/DeliverNotice.php
[configuracion]: ../../../app/Providers/AppServiceProvider.php
[ci]: ../../../.github/workflows/calidad.yml
[dependabot]: ../../../.github/dependabot.yml
[hook]: ../../../.githooks/pre-commit
[verificar]: ../../../bin/verify
[php]: ../../../composer.lock
[node]: ../../../package-lock.json
[compose]: ../../../compose.yaml
[pruebas-alertas]: ../../../tests/Feature/Support/SecurityAlertsTest.php
[procesador-alertas]: ../../../app/Support/Actions/SecurityAlerts.php
[config-alertas]: ../../../config/security.php
[programacion-alertas]: ../../../routes/security-console.php
[visibilidad]: ../../../app/Support/Queries/NoticeVisibility.php
