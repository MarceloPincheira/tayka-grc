# Riesgos, diligencia, incidentes, auditorías y comité

Revisión local del 20 de diciembre de 2026. Se contrastaron el [alcance funcional](../../GRC-alcance-funcional.md), la [arquitectura](../../Tayka-GRC-arquitectura.md), el [diseño de interfaz](../sistema-diseno.md) y los requisitos de [riesgos y acciones][spec-r], [diligencia][spec-d], [incidentes y auditorías][spec-i] y [comité][spec-c]. La [guía de operación](../riesgos-y-diligencia.md) detalla el flujo habitual. Las horas se expresan en UTC.

## 16. Matriz de riesgos

**Criterio y recorrido.** En Riesgos, registra escenario, activo, amenaza, vulnerabilidad, propietario y controles. Abre el detalle y elige **Evaluar riesgo o simular cambios**. Comprueba fecha, escala, motivo y respaldo de cada evaluación en el historial. Un borrador privado puede proyectar 10 aunque el residual vigente siga en 15.

**Revisión y corrección.** [AssessRisk](../../app/Risk/Actions/AssessRisk.php) exige verificación a la fecha para los controles del residual. [RiskQuery](../../app/Risk/Queries/RiskQuery.php) incluía controles de la evaluación inherente al calcular si faltaba verificación. Ahora usa solo los del último residual, como el panel. [ReviewDeadlines](../../app/Risk/Actions/ReviewDeadlines.php) avisa al oficial cuando ese residual pierde respaldo y existe una decisión vigente. La clave del aviso distingue decisión y evaluación para evitar duplicados. Se conserva el puntaje, la fecha y la versión original.

**Pruebas y límites.** [RiskTest][risk] comprueba simulación privada, vencimiento, ausencia de renovación, aprobación y rechazo de excepciones y aviso único tras dos ejecuciones. La vigencia se vuelve a consultar al abrir la ficha. El aviso depende del programador y las colas. El simulador no envía la propuesta al comité ni genera automáticamente un plan.

## 17. Plan de tratamiento

**Criterio y recorrido.** En el detalle de un riesgo, abre **Impacto de** un control. Revisa los riesgos, decisiones y acciones y sigue el enlace al plan. Usa **Evaluar efecto en este riesgo** para distinguir qué cambia en cada escenario.

**Revisión y corrección.** El filtro por identificador permitía deducir relaciones tras perder el permiso del control. [RiskController](../../app/Risk/Http/Controllers/RiskController.php) solo procesa ese filtro en Riesgos. [RiskQuery](../../app/Risk/Queries/RiskQuery.php) limita los resultados a las empresas donde puede leerse el control y exige acceso al riesgo. [Related.vue](../../resources/js/Pages/Risk/Cases/Related.vue) muestra las tareas autorizadas de cada acuerdo.

**Pruebas y límites.** [RiskTest][risk] cubre un control compartido, dos riesgos con efectos distintos y denegación del filtro con y sin identificador de riesgo. La visibilidad del control no da acceso al contenido de sus archivos ni a las acciones restringidas.

## 18. Cuestionarios y entregas a terceros

**Criterio y recorrido.** En Terceros, distingue la solicitud enviada de la recibida, elige un cuestionario y prepara otra versión. Revisa las preguntas iguales, nuevas y modificadas. Asigna área, persona y fecha. El oficial aclara discrepancias del mismo período y alcance antes de revisar y autorizar un paquete. La persona encargada descarga, revisa y entrega por el canal habitual. Solo después confirma la fecha real.

**Repetir una entrega.** Abre el cuestionario revisado y elige **Preparar nueva versión**. En **Origen del borrador** puedes conservar **Cuestionario completo** o seleccionar una entrega confirmada. La más reciente que puedes consultar de ese cuestionario aparece primero. El oficial o la persona que entregó el paquete necesitan permiso para crear cuestionarios en la empresa y acceso vigente a las referencias incluidas. Se mantienen empresa, dirección, tercero y alcance. Puedes cambiar las fechas y el título.

La copia desde una entrega toma los códigos y preguntas internos de los requisitos incluidos. Recupera la respuesta tal como aparece en el índice verificado, con sus ocultaciones, y deja vacíos los datos comparables internos. Solo vincula los controles y versiones compartidos. Si una versión perdió vigencia, revisa la sustituta antes de confirmar. Crear el borrador no genera otro ZIP ni registra un envío. El nuevo cuestionario requiere revisión y autorización propias.

**Revisión y corrección.**

- [PrepareQuestionnaire](../../app/Diligence/Actions/PrepareQuestionnaire.php) perdía la métrica y el valor al repetir una pregunta. Ahora los conserva en el borrador de las preguntas iguales y copia únicamente referencias documentales y controles autorizados. El original se mantiene intacto.
- Solo existía la copia del cuestionario completo, que podía incluir requisitos y respaldos omitidos en el paquete. El nuevo origen de entrega contrasta cuestionario, destinatario, perfil, confirmación, permisos y huella del ZIP. La prueba de [borrador desde una entrega confirmada][diligence] verifica por HTTP e Inertia las exclusiones, ocultaciones, reemplazos y el rechazo de una copia alterada, pendiente, ajena o sin autorización.
- El [recorrido de entrega en Playwright](../../tests/browser/audit-delivery.spec.ts) pasó en escritorio y móvil. Desde la interfaz se creó un cuestionario ficticio de dos preguntas, se excluyó una y se ocultó un término en la otra. La descarga del ZIP dejó el envío pendiente. Después de simular la confirmación, se eligió esa entrega para preparar la nueva versión. Al recargar, el borrador conservó solo la pregunta autorizada con el término oculto y la respuesta sin confirmar. La entrega original siguió siendo la única registrada. No hubo reenvío ni contacto con un destinatario real.
- La distribución verificaba la pertenencia al área solo al asignar. [Questionnaire](../../app/Diligence/Models/Questionnaire.php), [DiligenceQuery](../../app/Diligence/Queries/DiligenceQuery.php), [DiligenceController](../../app/Diligence/Http/Controllers/DiligenceController.php) y la [bandeja](../../app/Support/Queries/NoticeVisibility.php) vuelven a comprobar área, empresa, vigencia y permisos para actuar como responsable. Un permiso independiente de gestión sigue su propia autorización.
- [PackageArchive](../../app/Diligence/Services/PackageArchive.php) ocultaba cada término por separado, lo que podía dejar texto visible donde dos términos se solapaban. La ocultación reúne coincidencias sobre el texto original antes de generar el índice y las copias. [PackageController](../../app/Diligence/Http/Controllers/PackageController.php) comprueba de nuevo la integridad al confirmar y rechaza una fecha anterior a la descarga del encargado. [Packages.vue](../../resources/js/Pages/Diligence/Components/Packages.vue) explica cuándo falta autorización o vigencia.
- [Index.vue](../../resources/js/Pages/Diligence/Index.vue) conserva el foco de teclado al crear o cancelar, admite búsquedas sin tildes y permite limpiar filtros sin coincidencias.

**Pruebas y límites.** [QuestionnaireTest][diligence] cubre comparación, discrepancias, retiro de permisos, cambios de área, biblioteca, revalidación, aviso de documentos enviados, ocultación de términos solapados y alteración del ZIP tras descargarlo. El enmascaramiento de adjuntos se limita a texto y CSV en UTF-8. Excluye PDF, imágenes y Office cuando requieran ocultación y prepara una copia revisada. Nunca se envían archivos automáticamente. El canal externo y la recepción efectiva quedan fuera de la prueba.

## 25. Incidentes

**Criterio y recorrido.** Registra el servicio, fecha y hora, gravedad, medidas y riesgos. **Registrar seguimiento** permite actualizar las medidas y vincular nuevos respaldos.

**Revisión y corrección.** Un permiso sobre un activo podía coincidir por número con un servicio. [RiskPolicy](../../app/Risk/Policies/RiskPolicy.php) y [RiskQuery](../../app/Risk/Queries/RiskQuery.php) usan la [consulta tipada de inventario](../../app/Workspace/Queries/InventoryQuery.php) al seleccionar, guardar y mostrar el servicio. [CaseReports](../../app/Risk/Actions/CaseReports.php) conserva las medidas y los vínculos.

**Pruebas y límites.** [RiskTest][risk] usa un servicio y un activo con el mismo número. Comprueba la ocultación del servicio, el rechazo del alta y el acceso con el permiso correcto. También comprueba los vínculos con riesgos, evidencias y acciones. La ficha conserva las últimas medidas registradas. No reconstruye cada edición del texto de medidas.

**Cambio posterior a la auditoría.** La revisión original comprobó la guardia que correspondía al momento del incidente. Tras retirar la [función 11](personas.md), los incidentes nuevos se registran sin consultar turnos ni copiar contactos. El seguimiento conserva los datos históricos en la base y la consulta de incidentes los omite.

## 26. Auditorías

**Criterio y recorrido.** En Auditorías, define el período y registra hallazgos o no conformidades. El oficial puede autorizar o revocar a una persona mediante **Acceso individual de certificación**. Verifica con su cuenta el expediente durante el período acordado y la denegación al concluirlo.

**Revisión y corrección.** La autorización no consideraba asignaciones futuras de evidencia ni permisos directos. [RiskPolicy](../../app/Risk/Policies/RiskPolicy.php) comparte la consulta de elegibilidad entre la selección de cuentas y [CaseReports](../../app/Risk/Actions/CaseReports.php) al guardar. [Cases.vue](../../resources/js/Pages/Risk/Cases/Cases.vue) identifica la lectura temporal y excluye las operaciones internas.

**Pruebas y límites.** [RiskTest][risk] comprueba autorización por persona, inicio, vencimiento con la sesión abierta, revocación, denegación de escritura, lectura de otro expediente y exclusión por programación de evidencia. El expediente externo incluye sus hallazgos y excluye archivos, acuerdos, acciones y lista de lectores. Pertenecer a la firma auditora o prestar consultoría no concede acceso.

## 27. Planes de acción

**Criterio y recorrido.** Crea una acción desde el hallazgo, aun sin riesgo, o desde una respuesta confirmada. Añade otros orígenes en el plan. Registra avance, responsable y plazo interno. Para cerrar al 100 % selecciona evidencia vigente. Comprueba la fecha comprometida por destinatario tras reprogramar.

**Revisión y corrección.** [Treatment](../../app/Risk/Actions/Treatment.php) conserva una sola acción y la relación con cada origen. El enlace desde [ActionDetail.vue](../../resources/js/Pages/Risk/Actions/ActionDetail.vue) llevaba al cuestionario general. Ahora vuelve a la pregunta exacta. La consulta de decisiones muestra las acciones relacionadas con permiso vigente, incluso desde la ficha del control.

**Pruebas y límites.** [RiskTest][risk] y [QuestionnaireTest][diligence] verifican el origen, cierre con respaldo, dos destinatarios, efectos independientes y autorización de las tareas. El sistema conserva un compromiso por acción y destinatario. El área responsable gestiona cualquier comunicación para renegociarlo.

## Comité y suplencias

**Criterio y recorrido.** Eleva un riesgo, hallazgo, acción o control, configura el quórum y abre una votación. Comprueba el resultado en origen y en el acta. Los firmantes revisan la misma versión antes de firmar. Las correcciones del acta oficial son enmiendas. Para delegar, elige cuenta, permisos y período. La emergencia exige unanimidad de los habilitados y excluye al titular impedido.

**Revisión y corrección.** [CommitteeController](../../app/Risk/Http/Controllers/CommitteeController.php) contenía referencias documentales en la copia de los acuerdos del acta. Se filtran al redactar y al leer actas previas, conservando los originales históricos. El detalle de acciones también requiere permiso. [Committee](../../app/Risk/Actions/Committee.php) bloquea y revalida titular, candidato y vigencia antes de activar una emergencia. Si cambia la elegibilidad queda constancia de los votos y de la falta de activación. El informe de [ReviewDeadlines](../../app/Risk/Actions/ReviewDeadlines.php) omitía decisiones sobre evidencias y podía recoger actividad de permisos no delegados. Ahora contrasta los tipos de la bitácora con los permisos y usa un intervalo con inicio incluido y fin excluido.

**Pruebas y límites.** [CommitteeTest][committee] verifica unanimidad, cambios durante la votación, vencimiento, informe, agenda, firma y enmienda. [RiskTest][risk] revisa la salida del acta y la decisión en el control. Se mantiene pendiente la regla de voto del candidato integrante del comité, incluso si adquiere ese rol durante la votación. No se activa la suplencia en ese caso. El informe identifica actividad durante la delegación por tipo de recurso y fecha. Si un usuario tenía además un permiso propio sobre el mismo recurso, la bitácora no distingue cuál de los dos permisos usó.

## Evidencia local

Se usaron cuentas y datos ficticios, PostgreSQL aislado y almacenamiento de pruebas. La línea base de Pest pasó 27 casos y 776 aserciones. Tras reproducir las brechas y corregirlas, el grupo pasó **38 casos y 1.034 aserciones**. Pint y Larastan pasaron para los módulos y sus pruebas. [Vitest](../../tests/frontend/risk.test.ts) pasó tres casos de filtrado, búsqueda y enlaces. El [recorrido de Playwright](../../tests/browser/audit-risk.spec.ts) pasó en escritorio y móvil en la integración local. Comprueba foco al crear y cancelar, registro de la respuesta, compromiso, navegación de vuelta, búsqueda y ancho de página. La inspección visual detectó que el filtro Empresa se comprimía en las cuatro listas de riesgos. Se apilaron los filtros en pantallas estrechas y se verificó su posición y ancho a 390 píxeles.

Para repetir el grupo PHP con una base de pruebas vacía y exclusiva llamada `tayka_test_risk` y los servicios de desarrollo activos, ejecuta desde la raíz

```sh
docker compose exec -T -e DB_DATABASE=tayka_test_risk -e TEST_TOKEN=risk web vendor/bin/pest tests/Feature/Risk tests/Feature/Diligence --colors=never
docker compose exec -T web vendor/bin/pint --test app/Risk app/Diligence tests/Feature/Risk tests/Feature/Diligence
docker compose exec -T web vendor/bin/phpstan analyse --memory-limit=1G app/Risk app/Diligence tests/Feature/Risk tests/Feature/Diligence
docker compose run --rm -T --no-deps node node --run test -- tests/frontend/risk.test.ts
```

Prepara el servidor aislado y la compilación vigente según las [comprobaciones locales](../../README.md#comprobaciones-locales) antes de ejecutar el recorrido

```sh
docker compose run --rm -T browser node --run e2e -- tests/browser/audit-risk.spec.ts
```

### Seguridad y pendientes

| Referencia de la [matriz del proyecto](../../openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md) | Evidencia del grupo | Pendiente |
| --- | --- | --- |
| OWASP A01 y A06, ATT&CK T1078 | Autorización por objeto, empresa, rol, estado de cuenta y vigencia en las pruebas de incidentes, certificación, asignaciones y suplencias. | Seguridad y responsables funcionales deben validar la matriz de permisos y las cuentas del entorno objetivo. |
| OWASP A04, A08, A09 y A10, ATT&CK T1565 | Índice y adjuntos filtrados, prueba de ZIP alterado y rechazo con bitácora. Filtrado de actas sin cambiar la decisión original. | Operación debe verificar el almacenamiento externo, las claves, la retención y la respuesta ante fallos reales. |
| CIS Controls 16.8, 16.12 y 16.14 | Separación de pruebas, regresiones de autorización, análisis estático y amenazas revisadas en los flujos anteriores. | Seguridad y desarrollo deben revisar los resultados del despliegue, el uso con perfiles reales y la aceptación de cualquier riesgo residual. |

El navegador se ejercitó con perfil de oficial. Los límites de los demás perfiles se verificaron por HTTP. Quedan fuera de esta evidencia la aceptación del propietario, una revisión integral de accesibilidad con tecnologías de asistencia y la certificación de producción.

[risk]: ../../tests/Feature/Risk/RiskTest.php
[committee]: ../../tests/Feature/Risk/CommitteeTest.php
[diligence]: ../../tests/Feature/Diligence/QuestionnaireTest.php
[spec-r]: ../../openspec/changes/desarrollo-completo-tayka-grc/specs/riesgos-acciones/spec.md
[spec-d]: ../../openspec/changes/desarrollo-completo-tayka-grc/specs/debida-diligencia/spec.md
[spec-i]: ../../openspec/changes/desarrollo-completo-tayka-grc/specs/incidentes-auditorias/spec.md
[spec-c]: ../../openspec/changes/desarrollo-completo-tayka-grc/specs/comite-suplencias/spec.md
