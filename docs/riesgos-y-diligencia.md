# Riesgos, comité y debida diligencia

Esta guía sigue el [alcance funcional](../GRC-alcance-funcional.md) y la [arquitectura del sistema](../Tayka-GRC-arquitectura.md). Las horas se expresan en UTC. Las rutas pertenecen a la instalación de tu organización.

## Antes de empezar

Usa tu cuenta individual con segundo factor. El oficial concede los permisos funcionales según la operación y el alcance. La empresa seleccionada en una pantalla sirve como filtro. Para vincular un activo, un servicio, un control o un archivo también necesitas autorización sobre ese recurso.

| Menú | Ruta | Para qué sirve |
| --- | --- | --- |
| Riesgos | `/riesgos` | Registrar escenarios, evaluar, simular y consultar decisiones. |
| Acciones | `/acciones` | Mantener un único plan de tratamiento y sus vínculos. |
| Incidentes | `/incidentes` | Registrar el momento, el servicio, la guardia y las medidas adoptadas. |
| Auditorías | `/auditorias` | Revisar expedientes, hallazgos y no conformidades. |
| Comité | `/comite` | Preparar sesiones, votar, firmar actas y gestionar suplencias. |
| Terceros | `/terceros` | Preparar cuestionarios, revisar respuestas y autorizar entregas. |

## Evaluar y tratar un riesgo

1. En **Riesgos**, elige **Registrar riesgo**. Indica la empresa, el cargo propietario, el escenario, el activo, la amenaza y la vulnerabilidad. Vincula los controles pertinentes.
2. Abre el riesgo y selecciona **Evaluar riesgo o simular cambios**. El puntaje se obtiene multiplicando probabilidad por impacto. La escala por eje admite enteros de 2 a 100. Compara resultados de la misma escala.
3. Elige **Inherente** para registrar la exposición previa a los controles. En **Residual actual**, incluye los controles verificados en la fecha evaluada. El historial conserva fecha, autor, justificación y referencias a las versiones utilizadas.
4. En **Simulación privada**, añade o retira controles y estima los valores de los dos ejes. Hasta diez niveles por eje se pueden seleccionar en la cuadrícula. Para escalas mayores usa los campos numéricos. El borrador permanece privado y separado del dato vigente. La simulación carece de envío al comité y de generación automática de planes.
5. En **Aceptaciones y excepciones**, indica condiciones, límites y fechas. Una excepción requiere controles compensatorios, revisión y decisión del comité. Los plazos vencen sin renovación automática.

Si la última evaluación residual dio 15 y el borrador proyecta 10, el residual seguirá en 15 hasta otra evaluación. Cuando falte respaldo vigente, revisa la indicación **Verificación pendiente** y el historial. Usa **Impacto de** para consultar los riesgos de un control compartido y abre cada riesgo para ver sus decisiones y acciones.

### Una acción para varios orígenes

En **Auditorías**, abre el expediente y registra el hallazgo o la no conformidad. Desde ese hallazgo puedes **Crear acción** aunque todavía no haya un riesgo asociado. En el detalle de la acción, **Añadir vínculo** permite asociarla posteriormente a riesgos, hallazgos, incidentes o acuerdos aprobados. Usa **Evaluar efecto en este riesgo** para documentar el efecto de cada vínculo por separado.

Mantén el cargo responsable, progreso y plazo interno en la acción. El cierre al 100 % exige seleccionar un respaldo aprobado, vigente y accesible de la empresa. Cambiar el plazo interno conserva los compromisos externos. Si el nuevo plazo supera la fecha prometida, el oficial recibe un aviso.

En **Incidentes**, selecciona servicio, gravedad y fecha y hora del hecho. El expediente conserva las personas de guardia en ese momento. Si no existía un turno aplicable, el detalle lo indica. Usa **Registrar seguimiento** para actualizar las medidas y el estado o añadir riesgos y respaldos.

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
