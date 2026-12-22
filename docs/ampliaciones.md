# Continuidad, capacitación, cambios y privacidad

Los cuatro módulos comparten las empresas y los cargos de Organización. Las fichas se abren desde el listado o con un enlace que incluye el identificador del registro. El servidor comprueba la vigencia al abrir la ficha, guardar y descargar. Cada listado muestra hasta 25 registros por página.

## Accesos

En **Organización → Accesos**, solicita el permiso para la empresa o el registro correspondiente. El alta requiere administración con alcance de empresa o grupo. La cuenta de oficial conserva sus atribuciones. Una concesión pendiente, vencida o revocada no habilita operaciones.

| Destino | Permiso | Alcance individual |
| --- | --- | --- |
| Continuidad, `/continuidad` | `continuity` | Análisis del proceso, planes, simulacros y anexos |
| Capacitación, `/capacitacion` | `training` | Campaña y seguimiento de participantes |
| Cambios, `/cambios` | `changes` | Solicitud, versiones, decisiones e historial |
| Privacidad, `/privacidad` | `privacy` | Tratamiento, evaluaciones y conservación |
| Expedientes de privacidad | `privacy_cases` | Solicitudes e incidentes de los tratamientos autorizados |

Los permisos de consulta permiten abrir el detalle. Administrar incluye las operaciones del registro. En Cambios, **Aprobar** permite votar sin administrar el plan. Una persona convocada a capacitación con vínculo vigente en la empresa puede consultar su propia asignación y descargar sus propios respaldos. Ese acceso por participación excluye resultados de otros participantes y totales de la campaña.

Los expedientes requieren además permiso de consulta sobre *todos* los tratamientos afectados. Para responder se comprueba la administración de expedientes en cada tratamiento. En incidentes se exige también acceso al incidente original. Ver una ficha común de proveedor o un incidente nunca habilita por sí solo la consulta de su expediente.

## Registrar y comprobar la recuperación

1. En **Continuidad → Crear análisis**, elige la empresa, el proceso del inventario y el cargo. Registra impactos por duración en minutos. El tiempo objetivo de recuperación (RTO) debe caber en la interrupción máxima tolerable. El punto objetivo de recuperación (RPO) expresa cuántos minutos de datos se admite perder.
2. Selecciona servicios, activos y proveedores autorizados. La criticidad procede de los activos, contratos y relaciones de servicio que se pueden consultar. Cuando una referencia queda fuera del alcance, se oculta y se impide sustituir la versión desde una vista incompleta.
3. En **Crear versión del plan**, documenta activación, recursos, responsable, operación temporal, recuperación y retorno. Puedes incluir un anexo privado. Cada nueva versión conserva su vínculo con la versión del análisis utilizada.
4. En **Programar simulacro**, selecciona plan, escenario y fecha. Registra los participantes, resultados y evidencia. Si hay desviaciones, crea las mejoras en **Acciones** con cargo y plazo y vincúlalas al cerrar el ejercicio. La ficha permite volver a cada acción autorizada.
5. Compara por separado los minutos de recuperación y de datos perdidos. Una revisión posterior del análisis conserva los objetivos originales del ejercicio. El simulacro queda fuera del registro de incidentes.

## Organizar el plan anual

En **Capacitación**, filtra por año de inicio para consultar el plan. Al crear una campaña define objetivo, cargo, inicio, plazo, material y requisitos. Puedes exigir asistencia, puntaje mínimo de 0 a 100 o ambos.

La convocatoria incorpora las personas con asignación vigente en la empresa al publicar. Seleccionar áreas y cargos incluye a quienes cumplan cualquiera de esos criterios. Al dejar ambas listas vacías se convoca a toda la empresa. Las coincidencias se deduplican por persona. Las cuentas internas habilitadas reciben un aviso por campaña una vez confirmada la operación.

Cada participante puede confirmar la lectura. El gestor registra por separado asistencia e intentos, con sus evidencias. El puntaje se compara con el mínimo de la campaña. Al actualizar el material se mantiene cada intento con su fecha y versión. Una pantalla con una versión anterior debe actualizarse antes de registrar lectura o evaluación. La primera fecha en que se cumplen todos los requisitos habilita el certificado individual en HTML imprimible.

El seguimiento muestra personas convocadas, asistentes, aprobadas, pendientes y vencidas por campaña, sociedad y conjunto autorizado. Las asignaciones pendientes pasan a vencidas al día siguiente del plazo. Los totales de varias campañas suman asignaciones.

## Autorizar un cambio

En **Cambios → Solicitar cambio**, elige el tipo tecnológico u organizacional e identifica los procesos, servicios, activos, personas o controles afectados. Define los riesgos, las medidas y el número de autorizaciones. Describe cada paso de ejecución y reversión con cargo y fecha prevista. Incluye el criterio para revertir.

La aplicación registra cada decisión con su motivo, empresa, autor, fecha y versión. Cada cuenta vota una vez por versión. Un rechazo impide iniciar la ejecución de esa versión. Revisar el alcance antes de ejecutar conserva los votos anteriores y abre otra versión pendiente de autorización. Cuando un cambio afecta a dos sociedades, registra una solicitud en cada una.

Al ejecutar, registra en orden los pasos y sus respaldos. Si corresponde volver atrás, registra el motivo de la reversión y los pasos realizados. Después contrasta el resultado con el objetivo, detalla las desviaciones y vincula las acciones de seguimiento. El cierre exige revisión y evidencias íntegras. Las acciones vinculadas mantienen su propio estado.

## Gestionar datos personales

- **Tratamientos.** Registra categorías de titulares y datos, una base de legitimación por finalidad y la vigencia de cada relación con un encargado o destinatario. La ficha del proveedor se reutiliza por empresa.
- **Evaluación de impacto.** Registra riesgos para los titulares, medidas, responsable, riesgo residual, decisión y motivo. Al cambiar la finalidad queda una nueva versión pendiente de evaluación.
- **Derechos.** Abre el expediente con una referencia interna sin datos identificativos, derecho, tratamientos, fecha de recepción, responsable y plazo. La solicitud vencida permanece abierta hasta registrar resolución, fundamento, fecha de entrega y respaldo.
- **Conservación.** Selecciona una categoría de la versión actual e indica inicio, vencimiento y disposición prevista. Al vencer, documenta la ejecución o justifica una ampliación con fecha futura. Ambas decisiones requieren evidencia. El sistema conserva los vencimientos anteriores.
- **Incidentes.** Selecciona el incidente original del SGSI y los tratamientos afectados. Registra categorías comprometidas, impacto, medidas y decisión de notificación fundada con respaldo. El enlace permite seguir las acciones del incidente original. El registro de la decisión no realiza envíos externos.

## Custodia y operación

Los adjuntos admiten PDF, PNG, JPEG y texto plano de hasta 3 MiB. El disco `private` conserva el contenido cifrado bajo una clave aleatoria en `extension/`. PostgreSQL conserva los metadatos y la relación con el registro. Se verifican tamaño y SHA-256 al guardar y al descargar. Si la transacción revierte, se solicita eliminar su objeto. Los fallos de integridad bloquean la descarga. Las consultas de fichas, decisiones y descargas quedan en la bitácora. Los hitos conservan los cargos vigentes del actor en la empresa cuando existen.

Las migraciones `2026_12_23_070001` y `2026_12_23_070002` se aplican en orden. La segunda verifica los respaldos de la primera antes de transferir su custodia al disco privado. Para restaurar hay que preservar conjuntamente la base, los objetos y la clave de cifrado. La reversión del traslado conserva los objetos privados y recupera el contenido cifrado en la base tras verificarlo.

Quedan abiertas las decisiones institucionales sobre umbrales de aprobación, plazos por clasificación y proveedor del almacenamiento. Antes de producción corresponde validar la restauración con el proveedor elegido, la rotación de claves y la conciliación de posibles objetos huérfanos tras una interrupción del proceso.

## Evidencia de desarrollo y seguridad

Los criterios corresponden a [continuidad](../openspec/changes/roadmap-sgsi/specs/continuidad-negocio/spec.md), [capacitación](../openspec/changes/roadmap-sgsi/specs/capacitacion/spec.md), [cambios](../openspec/changes/roadmap-sgsi/specs/cambios-organizacionales/spec.md) y [privacidad](../openspec/changes/roadmap-sgsi/specs/privacidad/spec.md).

| Comprobación | Resultado observado |
| --- | --- |
| Primer ciclo TDD | Las nueve pruebas HTTP fallaron por rutas ausentes. La suite de Vitest falló al importar las reglas pendientes. Después de implementar pasaron nueve pruebas de Pest con 314 aserciones y cuatro de Vitest. |
| Segundo ciclo TDD | Tres de 19 casos fallaron al perder vínculos desde una vista parcial, registrar material desactualizado y cerrar un cambio con un respaldo dañado. Tras corregirlos pasaron los 19 casos con 472 aserciones. Los siete casos adicionales que pasaron al incorporarlos son regresiones. |
| Tercer ciclo TDD | Fallaron dos pruebas nuevas por ausencia del objeto cifrado en el disco privado y del cargo histórico del autor. Tras implementar pasaron 21 pruebas con 486 aserciones en la base aislada. |
| Regresiones | Pasaron 122 pruebas de identidad, arquitectura HTTP y primera tanda de los módulos. El recorrido de Playwright creó registros en los cuatro módulos tanto en escritorio como en móvil, con comprobación de accesibilidad en la ficha de privacidad. |
| Esquema y análisis | Se ensayó el ciclo de reversión y aplicación del traslado en una base de pruebas sin adjuntos. Con las dos migraciones aplicadas pasaron 29 pruebas de los módulos, privilegios y arquitectura HTTP con 541 aserciones. Pasó Larastan sobre los archivos del módulo y las dos migraciones. |

La [matriz de seguridad del proyecto](../openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md) da contexto a la siguiente selección.

| Referencias | Evidencia local | Pendiente en la instalación |
| --- | --- | --- |
| OWASP A01, MITRE ATT&CK T1078, CIS 6 | Caducidad y revocación, acceso entre filiales, certificados ajenos y exigencia de permisos en todos los tratamientos | Verificar revocación entre nodos y perfiles reales de operación |
| OWASP A04 y A08, MITRE ATT&CK T1565, CIS 3 | Cifrado, alteración del objeto y rechazo de cierre con respaldo dañado | Validar permisos del bucket, copias y recuperación de claves |
| OWASP A09, CIS 8 y 16 | Autoría y cargo históricos, rechazo de identidades enviadas, exclusión de la referencia del titular en bitácora | Aprobar retención y supervisar alertas en producción |

Para repetir la verificación se usan las [comprobaciones locales](../README.md#comprobaciones-locales) y los archivos [Pest](../tests/Feature/Extension/ExtensionTest.php), [Vitest](../tests/frontend/extension.test.ts) y [Playwright](../tests/browser/extension.spec.ts). La ejecución individual de Pest usa una base PostgreSQL desechable con prefijo `tayka_test` y un disco de pruebas independiente.

```sh
docker compose exec -T -e DB_DATABASE=tayka_test_extension web vendor/bin/pest tests/Feature/Extension
docker compose run --rm --no-deps -T node bun run test tests/frontend/extension.test.ts
```
