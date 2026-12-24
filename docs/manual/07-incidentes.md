# 07 · Incidentes, auditorías y continuidad

Si ocurrió una interrupción, regístrala en **Incidentes**. Si una revisión identificó un incumplimiento, documenta el hallazgo en **Auditorías**. Usa **Continuidad** para determinar cuánto tiempo puede detenerse el proceso y ensayar la recuperación.

## Registrar un incidente y sus primeras medidas

Necesitas permiso de gestión de incidentes y acceso al servicio de la empresa en **Inventario**. Reúne la hora del hecho, las medidas ya tomadas y los riesgos afectados que puedas identificar.

1. Abre **Activos y riesgos → Incidentes** (`/incidentes`) y pulsa **Registrar incidente**.
2. Escribe un título que identifique el hecho, por ejemplo «Interrupción de reservas durante la actualización». Elige la empresa y el servicio. Si falta el servicio, comprueba el inventario y tus permisos en esa empresa.
3. Selecciona la **Gravedad** según el criterio de tu organización. Introduce la **Fecha y hora del incidente (UTC)**. Convierte la hora local antes de registrarla. Una hora futura impide guardar.
4. En **Medidas de respuesta**, explica qué hiciste y el resultado observado. Por ejemplo, «Restauramos la versión anterior y comprobamos que se podían crear reservas».
5. Selecciona **Riesgos afectados** y **Evidencias verificadas** cuando corresponda. Pulsa **Registrar incidente** y comprueba el servicio, la gravedad y la fecha en la ficha.

![Listado de incidentes para localizar el registro que requiere seguimiento](imagenes/incidentes.png)

*Combina la búsqueda por nombre o número con el estado para recuperar el incidente correcto.*

## Actualizar el seguimiento y cerrar el incidente

1. En la fila del incidente, pulsa **Registrar seguimiento**. Selecciona **En proceso** mientras haya trabajo de respuesta pendiente.
2. Conserva las medidas previas que sigan siendo relevantes al editar el texto. Usa **Añadir riesgos afectados** y **Añadir evidencias** para incorporar lo descubierto durante la investigación. Pulsa **Guardar seguimiento**.
3. Abre **Riesgos afectados** para consultar los escenarios vinculados. Si queda una mejora pendiente, usa **Crear acción** en **Tratamiento y seguimiento** o vincula el incidente desde una acción existente. Comprueba su responsable y plazo en **Acciones**.
4. Cuando hayas verificado la recuperación, registra el resultado, selecciona **Cerrado** y guarda. Revisa por separado las acciones pendientes. Para actualizar un incidente cerrado, abre **Editar seguimiento del incidente** en su ficha.

## Preparar una auditoría y limitar la lectura externa

1. Entra en **Cumplimiento → Auditorías** (`/auditorias`) y pulsa **Registrar auditoría**. Indica nombre, empresa, **Inicio** y **Fin**. La fecha final puede coincidir con el inicio o ser posterior.
2. Selecciona las evidencias verificadas del expediente. Para una revisión interna, conserva **Sin acceso externo** si aparece esa opción. Pulsa **Registrar auditoría**.
3. Si eres oficial y gestionas la auditoría, puedes elegir al **Auditor externo de certificación** al crearla. También puedes abrir **Acceso individual de certificación** en la ficha, seleccionar **Auditor externo** y pulsar **Autorizar lectura**.
4. Verifica el nombre y número de la cuenta designada. Su acceso se limita al expediente y los hallazgos durante el período, incluidos ambos días. Las acciones internas, las decisiones del comité y las descargas quedan fuera de esa vista. Para finalizar el permiso antes, pulsa **Revocar acceso** junto a la cuenta.

Si la cuenta no aparece, revisa si el período terminó o si la persona conserva permisos internos, asignaciones de evidencia, lecturas documentales activas o suplencias incompatibles. El auditor interno utiliza sus permisos habituales.

![Auditorías disponibles y períodos de revisión](imagenes/auditorias.png)

*El período indica cuándo se realiza la auditoría. Comprueba también los hallazgos abiertos en el expediente.*

## Convertir un hallazgo en una acción

1. Pulsa **Añadir hallazgo** desde la lista. Dentro de la ficha, usa **Registrar hallazgo o no conformidad**. Si ya hay pendientes, despliega **Añadir hallazgo o no conformidad**.
2. Describe el hecho observado. En **Tipo**, elige **Hallazgo** o **No conformidad**. Selecciona las **Evidencias del hallazgo** y pulsa **Registrar hallazgo**. Comprueba su número en **Hallazgos y no conformidades**.
3. En el hallazgo, pulsa **Crear acción** para asignar una corrección aunque todavía no exista un riesgo asociado. Si ya hay una acción para el mismo problema, usa **Añadir vínculo** desde esa acción.
4. Vuelve al expediente y pulsa **Revisar hallazgo pendiente**. En el hallazgo, abre **Registrar seguimiento**, actualiza el estado, añade las evidencias y pulsa **Guardar seguimiento**. Comprueba el recuento de **Hallazgos abiertos**.

## Analizar el impacto de una interrupción

Para crear el análisis de impacto en el negocio (BIA), necesitas acceso al proceso del inventario y permiso para gestionar la continuidad de la empresa.

1. Ve a **Activos y riesgos → Continuidad** (`/continuidad`) y pulsa **Crear análisis**. Indica empresa, nombre, cargo responsable y proceso.
2. Completa **Objetivos en minutos**. Si el proceso tolera como máximo dos horas de interrupción, escribe 120. Fija el tiempo objetivo de recuperación (RTO), por ejemplo 75. Debe ser igual o inferior al máximo. Si admitirías perder los últimos diez minutos de datos, indica 10 en la pérdida máxima de datos (RPO).
3. En **Impacto por duración**, explica qué ocurre tras cada intervalo. Usa **Agregar duración** para distinguir, por ejemplo, retrasos a los 30 minutos y cancelaciones a los 90. Usa duraciones positivas distintas.
4. Selecciona servicios, activos y proveedores relacionados. Pulsa **Guardar análisis** y revisa los objetivos. Usa **Nueva versión** si cambian las condiciones del mismo proceso.

![Formulario de análisis de continuidad con el proceso y sus objetivos de recuperación](imagenes/continuidad.png)

*Expresa los tres objetivos en minutos y comprueba la versión del análisis antes de preparar el plan.*

## Probar el plan de recuperación

1. En **Planes de recuperación**, despliega **Crear versión del plan**. Asigna el cargo responsable y detalla activación, recursos, operación temporal, recuperación y retorno al servicio. Puedes añadir un anexo. Pulsa **Guardar plan**.
2. En **Simulacros**, abre **Programar simulacro**. Elige el plan y comprueba la versión del BIA. Indica fecha y escenario y pulsa **Programar**.
3. Tras el ejercicio, abre **Registrar resultado**. Anota participantes, resultado, desviaciones y minutos reales de recuperación y pérdida de datos. Vincula las acciones de mejora disponibles. Adjunta evidencia en TXT, PDF, PNG o JPEG de hasta 3 MiB.
4. Revisa las cifras antes de pulsar **Cerrar simulacro**. El resultado se registra una sola vez. Comprueba ambos objetivos por separado. Recuperar en 70 minutos cumple un RTO de 75, pero perder 12 minutos de datos excede un RPO de 10. El resultado conserva los objetivos de la versión ensayada.

---

[← Riesgos y acciones](06-riesgos.md) · [Índice del manual](README.md) · [Debida diligencia →](08-terceros.md)
