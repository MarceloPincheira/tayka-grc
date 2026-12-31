# Riesgos, comité y debida diligencia

Esta guía sigue el [alcance funcional](../GRC-alcance-funcional.md) y la [arquitectura del sistema](../Tayka-GRC-arquitectura.md). Las horas se expresan en UTC. Las rutas pertenecen a la instalación de tu organización.

Para un recorrido paso a paso, elige [evaluar un riesgo](manual/06-riesgos.md#registrar-un-escenario-y-elegir-el-método), [llevar un asunto a votación](manual/09-gobierno.md#llevar-un-asunto-a-votación) o [preparar un cuestionario](manual/08-terceros.md#crear-un-cuestionario-o-repetir-una-solicitud).

## Antes de empezar

Usa tu cuenta individual con segundo factor. El oficial concede los permisos funcionales según la operación y el alcance. La empresa seleccionada en una pantalla sirve como filtro. Para vincular un activo, un servicio, un control o un archivo también necesitas autorización sobre ese recurso.

| Menú | Ruta | Para qué sirve |
| --- | --- | --- |
| Riesgos | `/riesgos` | Registrar escenarios, evaluar, simular y consultar decisiones. |
| Riesgos → Ciclos de evaluación | `/riesgos/ciclos` | Revisar un conjunto de escenarios por período, justificar su tratamiento y cerrar el informe. |
| Acciones | `/acciones` | Mantener un único plan de tratamiento y sus vínculos. |
| Incidentes | `/incidentes` | Registrar el momento, el servicio, la gravedad y las medidas adoptadas. |
| Auditorías | `/auditorias` | Revisar expedientes, hallazgos y no conformidades. |
| Comité | `/comite` | Preparar sesiones, votar, firmar actas y gestionar suplencias. |
| Terceros | `/terceros` | Preparar cuestionarios, revisar respuestas y autorizar entregas. |

## Evaluar y tratar un riesgo

1. En **Riesgos**, elige **Registrar riesgo**. Selecciona el [método](#elegir-el-método), la empresa, el activo o proceso del inventario y el cargo propietario. Describe el escenario, la amenaza y la vulnerabilidad. Vincula los controles pertinentes.
2. Abre el riesgo y selecciona **Evaluar riesgo o simular cambios**. Guarda el **Inherente** antes de estimar un residual guiado. La matriz y el cálculo se actualizan a medida que completas los factores.
3. En **Residual actual**, revisa el inherente de referencia. Se usa el más reciente hasta la fecha elegida. Para justificar una reducción en los métodos guiados, selecciona al menos un control verificado a esa fecha. El historial conserva los factores, la fecha, el autor, la justificación y las referencias utilizadas.
4. En **Simulación privada**, añade o retira controles y estima el resultado. El borrador permanece privado y separado del dato vigente. La simulación carece de envío al comité y de generación automática de planes.
5. En **Aceptaciones y excepciones**, indica condiciones, límites y fechas. Una excepción requiere controles compensatorios, revisión y decisión del comité. Los plazos vencen sin renovación automática.

Si la última evaluación residual dio 15 y el borrador proyecta 10, el residual seguirá en 15 hasta otra evaluación. Cuando falte respaldo vigente, revisa la indicación **Verificación pendiente** y el historial. Usa **Impacto de** para consultar los riesgos de un control compartido y abre cada riesgo para ver sus decisiones y acciones.

### Elegir el método

El método se conserva durante la vida del escenario. Los registros anteriores mantienen la **Matriz simple**, que multiplica probabilidad por impacto. Cada eje admite entre 2 y 100 niveles. Puedes elegir una celda si hay hasta 10 niveles y usar los campos numéricos en escalas mayores.

**Por activo**. Valora confidencialidad, integridad y disponibilidad de 1 a 5. Multiplica su promedio sin redondear por la frecuencia de la amenaza y por la vulnerabilidad, ambas entre 1 y 4. La matriz de 4 × 4 muestra el resultado sobre 80. En evaluaciones derivadas se conservan las tres dimensiones del activo. Por ejemplo, con niveles 5, 4 y 2, amenaza 4 y vulnerabilidad 2, el inherente es 29,33. Si los ejes bajan a 2 y 1, el residual es 7,33.

**Por proceso**. La probabilidad parte de 1 y aumenta en un punto por cada respuesta afirmativa sobre exposición, frecuencia, participación e incidentes. Multiplícala por el impacto de 1 a 5. Para el residual, elige controles y valora su aplicación, seguimiento, responsabilidad, prevención y documentación. El promedio redondeado al entero más próximo determina el grado de protección.

| Protección | Grado 1 | Grado 2 | Grado 3 | Grado 4 | Grado 5 |
| --- | ---: | ---: | ---: | ---: | ---: |
| Específica | 1 | 0,80 | 0,60 | 0,40 | 0,20 |
| Genérica | 1 | 0,95 | 0,90 | 0,85 | 0,80 |

Sin controles el factor es 1. Tres respuestas afirmativas e impacto 5 dan un inherente de 20 sobre 25. Una protección específica de grado 4 da un residual de 8. La posición en la matriz sigue siendo probabilidad 4 e impacto 5, y el color en la ficha refleja el puntaje ajustado. En las distribuciones de Riesgos y del Panel ejecutivo, la banda de la celda se determina con el producto de los ejes.

Las bandas son orientativas. La cuadrícula por activo usa los intervalos 1–4, 5–8, 9–12 y 13–16 para colorear la base. En la evaluación por activo, los límites superiores del puntaje sobre 80 son 4, 18, 48 y 80. En procesos, los cortes 3, 5, 10 y 15 pertenecen a la banda que empieza en ese valor. El grupo debe definir su apetito de riesgo y los criterios de aceptación. Cada decisión requiere el flujo de aprobación correspondiente.

### Corregir el título de un escenario

Si un título importado solo identifica una fila, abre la ficha y elige **Corregir título**. Escribe el evento que identifica al riesgo, por ejemplo «Interrupción del servicio de reservas», y pulsa **Guardar título**. Necesitas permiso de gestión sobre ese riesgo. Se conservan su número, propietario, evaluaciones y acciones. La bitácora registra la cuenta y ambos títulos. Si otra persona ya cambió el título, actualiza la ficha y revisa su corrección antes de volver a guardar.

### Organizar un ciclo de evaluación

Para consultar o imprimir el ciclo necesitas acceso de lectura a **Riesgos** en toda la empresa seleccionada. Un permiso individual sobre un escenario solo da acceso a ese escenario. Crear, revisar, cerrar o preparar el ciclo siguiente requiere gestión de riesgos en la empresa. Los permisos se vuelven a comprobar al realizar cada operación.

1. En **Riesgos → Ciclos de evaluación**, pulsa **Nuevo ciclo**. Solo se ofrecen empresas y métodos con escenarios existentes que puedes gestionar. Si falta uno, regístralo antes en la matriz.
2. Escribe un nombre, elige una empresa y un método, indica el inicio y fin del período y fija **Próxima revisión** para una fecha posterior al fin. Para separar métodos o sociedades, crea ciclos distintos.
3. Indica el **Umbral de apetito (%)** entre 0 y 100 y explica el **Criterio de tratamiento**. Con un umbral del 40 %, un residual de 10/25 está en el límite y uno de 12/25 lo supera. La marca **Sobre el umbral** orienta la revisión. La organización define cómo tratar cada caso.
4. Busca por número o nombre. **Seleccionar visibles** suma los resultados a tu selección. **Limpiar selección** elimina todas las marcas. Cambiar de empresa o método también limpia la selección. Comprueba el total de 1 a 500 escenarios distintos y pulsa **Crear ciclo**. El ciclo enlaza las fichas originales.

### Resolver los pendientes y cerrar

1. Abre el ciclo en **Seguimiento**. Compara **Riesgo inherente** y **Riesgo residual**. Selecciona un contador para ver sus escenarios y puntajes. En **Tratamiento por escenario**, busca por nombre, número o cargo y filtra por **Pendientes**. Este filtro afecta la lista y mantiene el avance y las matrices del ciclo completo.
2. Usa **Evaluar en la ficha** para registrar las evaluaciones que falten y regresa con **Volver al ciclo de evaluación**. El ciclo toma el último registro de cada fase desde el inicio del período hasta hoy o el fin del período, lo que ocurra primero. Ambas fechas se incluyen. Las simulaciones privadas quedan fuera.

| Estado | Qué revisar |
| --- | --- |
| Sin evaluar, Sin inherente o Sin residual | Registra la fase que falta dentro del período. Comprueba también la fecha en la ficha. |
| Actualizar residual | Registra el residual después del último inherente. A igual fecha importa el orden de registro. En activos y procesos usa como referencia ese mismo inherente. |
| Verificación pendiente | Revisa la vigencia actual de los respaldos de los controles usados en el residual. El puntaje sigue visible mientras se resuelve la verificación. |
| Tratamiento pendiente o Revisión desactualizada | Revisa el par de evaluaciones vigente. Si cambió alguna, vuelve a justificar la estrategia. |

3. En **Revisar tratamiento**, elige **Reducir**, **Evitar**, **Transferir** o **Aceptar**, escribe la justificación y pulsa **Guardar revisión**. La revisión conserva la cuenta, fecha y evaluaciones de referencia. Mientras esté abierto el ciclo puedes **Modificar tratamiento**. Para formalizar una aceptación o crear una acción usa la ficha original. La estrategia por sí sola deja intactos el puntaje y las decisiones formales.
4. Cuando todos los escenarios estén revisados, pulsa **Preparar cierre** y **Confirmar cierre**. Se vuelven a comprobar las evaluaciones y los respaldos. Puedes cerrar antes del fin del período. Si lo haces, el informe conservará el corte de ese momento y excluirá evaluaciones posteriores. El cierre es definitivo y queda en bitácora.
5. Elige **Imprimir o guardar PDF** y selecciona el destino en el navegador. Un ciclo abierto refleja la consulta actual. El **Informe histórico** conserva títulos, cargos, fechas, puntajes y estrategias del cierre aunque las fichas cambien. Para escalas múltiples o de más de seis niveles se imprimen las celdas ocupadas con sus coordenadas y cantidades.
6. En la fecha indicada, **Seguimiento** muestra **Revisión pendiente**. Pulsa **Preparar siguiente ciclo** para reutilizar empresa, método, escenarios, umbral y criterio. Asigna otro nombre y fechas, comprueba la selección y confirma la creación. El proceso es manual. El nuevo ciclo consulta las evaluaciones de su propio período y requiere revisar de nuevo los tratamientos.

Consulta la [guía del panel ejecutivo](auditoria/panel.md#comparar-las-matrices-de-riesgo) para conciliar las fechas, los contadores y los umbrales del ciclo con **Resumen**.

### Revisar el estado del SGSI

En **Resumen**, aplica los filtros del panel. La matriz muestra la última evaluación al corte de la fase elegida, inherente o residual, y separa los métodos y escalas. El color corresponde al producto de los ejes de cada celda, incluso si está vacía o contiene puntajes ajustados distintos. Selecciona una celda ocupada para identificar los escenarios. Los escenarios sin residual se cuentan aparte. El umbral porcentual opcional se compara con el máximo de cada método.

En **Análisis GAP**, la brecha es el objetivo menos el nivel actual de cada evaluación. El radar agrupa los alcances de cada control y prioriza los seis controles con mayor brecha media antes de redondear. Los promedios generales incluyen todas las evaluaciones del corte. La proyección solo promedia los valores registrados. Usa **Ver análisis** para consultar el detalle. **Requieren atención** reúne las tres fechas pendientes más próximas, incluidas las vencidas, y hasta tres controles por verificar. Las tarjetas y los encabezados abren las listas completas.

### Una acción para varios orígenes

En **Auditorías**, abre el expediente y registra el hallazgo o la no conformidad. Desde ese hallazgo puedes **Crear acción** aunque todavía no haya un riesgo asociado. En el detalle de la acción, **Añadir vínculo** permite asociarla posteriormente a riesgos, hallazgos, incidentes o acuerdos aprobados. Usa **Evaluar efecto en este riesgo** para documentar el efecto de cada vínculo por separado.

Mantén el cargo responsable, progreso y plazo interno en la acción. El cierre al 100 % exige seleccionar un respaldo aprobado, vigente y accesible de la empresa. Cambiar el plazo interno conserva los compromisos externos. Si el nuevo plazo supera la fecha prometida, el oficial recibe un aviso.

En **Incidentes**, selecciona el servicio, la gravedad y la fecha y hora del hecho. Usa **Registrar seguimiento** para actualizar las medidas y el estado o añadir riesgos y respaldos.

## Autorizar una auditoría de certificación

El auditor interno trabaja con permisos funcionales. Una relación comercial, una consultoría de preparación o pertenecer a la misma firma que el auditor designado no confieren acceso.

1. El oficial define la empresa y las fechas de inicio y fin de la auditoría. En **Acceso individual de certificación** elige la cuenta activa de la persona designada. Debe estar libre de privilegios internos incompatibles, asignaciones de evidencia, lecturas documentales activas y suplencias.
2. Comprueba que la cuenta pueda consultar únicamente el expediente autorizado y sus hallazgos. La vista de certificación excluye edición, acciones internas, acuerdos del comité, lista de lectores y referencias o descargas de archivos. Si hace falta facilitar documentación, prepara una entrega autorizada por el canal acordado.
3. Para anticipar el fin del acceso, usa **Revocar acceso** en el expediente correspondiente.

El período incluye los dos días indicados. Antes del inicio y desde el día siguiente al cierre, la aplicación deniega nuevas consultas del expediente, incluso si la sesión sigue abierta. La revocación se revisa en cada solicitud. La baja laboral sigue el procedimiento global de la organización.

## Decisiones del comité y suplencias

- El oficial puede **Elevar al comité** un riesgo, un hallazgo o una acción. También puede seleccionar un control en la agenda. Revisa las propuestas de seguimiento ordenadas por plazo. Al crear una sesión se incorporan los asuntos sin asignar, incluidos los postergados.
- Los integrantes pueden configurar quórum y mayoría por tipo. Al abrir la votación se fijan los votantes habilitados, el quórum y el porcentaje de votos favorables sobre los emitidos. La abstención cuenta como voto emitido. Una votación urgente se abre fuera de sesión, se comunica por la bandeja y lleva plazo.
- El resultado queda vinculado al origen. Los asuntos urgentes resueltos se incorporan al acta correspondiente. La decisión sobre un riesgo se puede comparar con su evaluación actual. Un acuerdo aprobado puede originar una acción.
- Para redactar el acta, espera al inicio de la sesión y resuelve o posterga los asuntos pendientes. Registra asistentes, deliberaciones y firmantes. Cada firmante revisa y firma la misma versión. Cada nueva versión requiere firmas propias. Tras oficializar, las correcciones se agregan mediante enmiendas.
- En la suplencia programada, el titular elige cuenta, permisos y período. Al finalizar o revocar, el titular recibe un informe con actividad y pendientes. La suplencia de emergencia requiere unanimidad. El oficial impedido queda excluido. **Si el candidato integra el comité, el cómputo de su voto sigue pendiente de definición y la suplencia queda sin activar.**

## Preparar una solicitud o respuesta a terceros

1. En **Crear cuestionario**, selecciona **Recibido de un tercero** o **Solicitado a un tercero**. Indica empresa, tercero, alcance y período. Usa una pregunta por línea, por ejemplo `A01 | ¿Se revisan los permisos de acceso?`. Cada código debe ser único y se conserva entre versiones. Se admiten hasta 500 preguntas y 100 000 caracteres en el campo completo.
2. En **Preparar nueva versión**, deja el campo de preguntas vacío para recuperar las de la versión elegida o pega la lista revisada. Un código nuevo identifica una pregunta nueva. Para un código existente se compara el texto. Solo las iguales recuperan la respuesta y sus respaldos como borrador pendiente de confirmación.
3. Para distribuir el trabajo, selecciona el área, el cargo responsable y el plazo. Los titulares vigentes en esa área y empresa necesitan permisos de consulta y actualización de terceros. La asignación genera un aviso en la bandeja de cada titular autorizado.
4. Revisa las sugerencias de la biblioteca y confirma cada respuesta. Las sugerencias corporativas pueden reutilizarse entre empresas. Las referencias de respaldo de una empresa no se trasladan automáticamente a otra.
5. Para comparar datos estructurados, usa el mismo nombre de métrica. Se señalan diferencias de valor dentro de la misma empresa, alcance y período. El oficial debe aclarar las discrepancias antes de confirmar la revisión, que bloquea la edición de las respuestas. Para corregir después, prepara otra versión.
6. El oficial puede aprobar respuestas para la biblioteca empresarial o corporativa. Si cambia o vence un respaldo, se retira la sugerencia y se avisa al responsable. Para revalidar, revisa la versión sustituta, prepara una nueva respuesta y vuelve a aprobarla.
7. Una respuesta confirmada permite vincular una acción existente o crear otra. Registra la fecha comprometida con el destinatario. El sistema mantiene un plazo externo por acción y destinatario y rechaza sobrescribirlo con una fecha distinta al añadir otro vínculo.

## Autorizar y confirmar una entrega

**La generación y la descarga dejan el envío pendiente.** La aplicación conserva el ZIP en almacenamiento privado y el área encargada realiza el envío por su canal habitual.

1. El oficial abre un cuestionario revisado y crea o elige un perfil de la misma empresa y destinatario. Comprueba campos autorizados, códigos excluidos, versiones excluidas y términos que deben ocultarse. Si preparas otra versión del cuestionario, revisa especialmente los códigos nuevos y las versiones sustitutas.
2. Escribe un término por línea. La ocultación sustituye coincidencias literales sin distinguir mayúsculas en el índice y las copias de texto UTF-8. Los originales permanecen intactos. Para ocultar datos en PDF, imágenes u Office, excluye el archivo o prepara una copia revisada y aprobada. Los adjuntos del ZIP admiten hasta 25 MiB en total. Si se supera ese tamaño, divide la entrega por requisitos.
3. Elige a la persona encargada del envío y pulsa **Autorizar y generar ZIP**. Necesita permisos vigentes de consulta y actualización sobre el cuestionario, además de los permisos para los controles y archivos incluidos. El paquete contiene `indice.json` por requisito y los adjuntos autorizados.
4. La persona designada descarga y revisa el ZIP. Comprueba destinatario, requisitos, versiones y ocultaciones antes de entregarlo. Si se pierde acceso o queda obsoleto un respaldo, la descarga puede quedar bloqueada aunque el perfil solo exporte respuestas. Prepara una versión actualizada antes de continuar.
5. Tras la entrega efectiva, la misma persona selecciona **Confirmar entrega realizada**, indica fecha y hora UTC y confirma. Se conservan destinatario, responsable, autorización y versiones entregadas. Si cambia una versión compartida, el oficial puede consultar a qué destinatarios se entregó y decidir el seguimiento.

## Operación y evidencia de verificación

El programador ejecuta `grc:revisar-riesgos` y `grc:revisar-entregas` cada cinco minutos. El primero revisa votos vencidos, suplencias y decisiones, con avisos desde siete días antes de las fechas de revisión o vencimiento. El segundo comprueba respaldos de la biblioteca y versiones compartidas. Para los avisos se necesitan el programador y los trabajadores de colas. Los permisos temporales se verifican durante cada operación.

Las [pruebas de riesgos y auditorías](../tests/Feature/Risk/RiskTest.php), [comité](../tests/Feature/Risk/CommitteeTest.php) y [entregas](../tests/Feature/Diligence/QuestionnaireTest.php) cubren restricciones de lectura, permisos temporales, trazabilidad e integridad del ZIP. El [recorrido de navegador](../tests/browser/risk.spec.ts) verifica evaluación, simulación, agenda y repetición de cuestionarios en escritorio y móvil. La [matriz de seguridad](../openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md) reúne el alcance de la validación del proyecto y los pendientes.
