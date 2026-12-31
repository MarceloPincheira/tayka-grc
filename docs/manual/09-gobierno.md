# 09 · Panel, comité y revisión de dirección

En **Resumen** puedes investigar una cifra. En **Gobierno** puedes medir su evolución, someter una decisión al comité y conservar el estado que revisó la dirección. Antes de presentar un resultado, anota la empresa, el alcance y la fecha de corte.

## Interpretar el panel ejecutivo

1. Abre **Resumen → Filtros del panel**. Elige **País**, **Empresa** si aparece, **Alcance** y las fechas. Con un sistema de gestión común, la consulta puede abarcar directamente el grupo. **Hasta** fija el corte y, si lo dejas vacío, se usa la fecha de hoy. Si el alcance elegido no estaba vigente en esa fecha, el panel muestra un aviso y selecciona **Todos**. Elige otro alcance disponible si quieres acotar el resultado.
2. Pulsa **Aplicar** y despliega **Controles**. Compara la implementación con la verificación. Una sociedad que tiene varios servicios aplicables solo completa el control cuando los cubre todos. Un filtro de empresa acota lo que estás mirando y mantiene el denominador corporativo. Si aparece **Alcance parcial**, pide a alguien autorizado que contraste el resto.
3. Pulsa **Volver al resumen**. En **Matriz de riesgos**, alterna **Inherente** y **Residual actual**. Elige el método y la escala. El total de la fase suma los métodos y el número del selector corresponde a la combinación elegida. Pulsa una celda con riesgos para investigar cuáles la componen. La última evaluación de cada fase anterior o igual al corte puede preceder a **Desde**. **Ver matriz** abre los datos vigentes de la empresa, el método y la escala seleccionados. Los filtros de país, alcance, período y umbral se aplican solo en el panel.
4. Abre **Ver análisis** en **Análisis GAP**. Contrasta el nivel actual y el objetivo por alcance. Un control con dos alcances puede producir dos evaluaciones distintas. Si aún faltan datos para el radar, revisa la tabla de madurez.
5. Consulta **Incidentes** para ver también los hallazgos y **Acciones** para comparar plazos internos y compromisos externos. Un plazo que vence el día del corte sigue en fecha. El panel muestra el avance actual de las acciones y el estado actual de los incidentes y hallazgos, incluso al consultar una fecha anterior.

| Si el panel muestra | Qué significa | Qué revisar |
| --- | --- | --- |
| Sin evaluar | Faltan ambas fases | Registra una primera evaluación |
| Sin residual | Solo hay inherente | Evalúa los controles y registra el residual |
| Sin inherente | Solo hay residual | Revisa la evaluación de origen |
| Verificación pendiente | Algún control del residual carece de respaldo verificado al corte | Abre la solicitud o revisa la vigencia del respaldo |

La última marca puede coexistir con otras. Evita sumar todas las etiquetas como si fueran escenarios diferentes. En [Riesgos y acciones](06-riesgos.md#interpretar-las-matrices-y-localizar-escenarios) se explica cómo interpretar colores, puntajes y simulaciones.

## Crear un indicador y comprobar su umbral

Necesitas permiso de gestión del panel en la empresa. Para calcular incidentes también necesitas permiso de consulta de incidentes en la empresa. Para contar lecturas necesitas permiso de gestión documental en esa empresa. Abre **Gobierno → Indicadores**. Usa un **KPI** para seguir el desempeño, un **KRI** para vigilar una exposición o un **OKR** para asociar un resultado clave a un objetivo escrito.

1. Pulsa **Nuevo indicador**, selecciona la empresa y elige **Registro manual** o una métrica disponible en **Fuente de medición**. Para una métrica del sistema, lee su descripción y comprueba que mida lo que buscas.
2. Elige tipo y nombre. Si es un OKR, completa el objetivo. Para un registro manual, indica la unidad, por ejemplo minutos.
3. Usa **Mínimo** si necesitas alcanzar o superar un valor, o **Máximo** si necesitas mantenerte por debajo o en el límite. Escribe el umbral si quieres comparar el resultado. Pulsa **Guardar indicador**.
4. Despliega el indicador. Para una medición manual, elige **Fecha**, escribe el valor y pulsa **Registrar medición**. Para una métrica del sistema, completa **Inicio del período** y **Fin del período** y pulsa **Calcular y registrar**.
5. Comprueba la confirmación, la unidad y el historial. Si no ves el registro, amplía el período. Cada indicador admite una sola medición por fecha. En las métricas automáticas cuenta la fecha de fin. Tras la primera medición se conservan la fuente, el tipo y la unidad.
6. En una medición calculada, pulsa **Ver origen**. Compara la cifra registrada con el recuento actual del mismo período. Puedes abrir el incidente o la versión documental disponible y consultar **Confirmaciones y constancias externas**. Si el recuento cambió, el sistema conserva la cifra guardada. Basta con acceso de consulta al panel y el permiso correspondiente sobre la fuente. Las mediciones manuales se identifican como **Manual**.

![Formulario de indicador con la fuente, el tipo, la unidad, el criterio y el umbral](imagenes/nuevo-indicador.png)

*Un tiempo de recuperación de 74 minutos cumple un máximo de 90. Con 96 minutos, la misma ficha queda fuera del umbral.*

![Indicadores por empresa con su última medición y el resultado frente al umbral](imagenes/indicadores.png)

*Filtra los indicadores y despliega la fila que quieres explicar. La ausencia de medición tiene un significado distinto de un valor de cero.*

## Llevar un asunto a votación

1. Desde la ficha de un riesgo, hallazgo o acción, el oficial puede usar **Elevar al comité**. También puede abrir **Gobierno → Comité → Agenda → Añadir asunto**, revisar las propuestas de seguimiento y vincular el registro de origen.
2. Escribe la decisión concreta que se solicita. Busca el asunto en **Agenda y votaciones**. Usa **Editar asunto o asignar sesión** si debes modificar la propuesta o elegir una sesión. Los asuntos sin asignar, incluidos los postergados, se incorporan al crear una sesión.
3. En **Preparar votación**, elige una sesión o **Urgente fuera de sesión**. Completa **Plazo de votación (UTC)** en ambos casos. Revisa el quórum y la mayoría o indícalos si aún falta la regla para ese tipo de asunto. Al pulsar **Abrir votación y avisar** se fijan los votantes y las reglas.
4. Si eres votante, abre el asunto, revisa sus antecedentes y registra tu voto. La abstención cuenta como voto emitido. En **Decisiones** verifica el resultado y su relación con el registro de origen.
5. En **Sesiones y actas**, una vez iniciada la sesión, resuelve o posterga los asuntos pendientes. Registra asistentes, deliberaciones y firmantes. Cada firmante debe revisar y firmar la misma versión. Una versión nueva exige sus propias firmas. Tras oficializar el acta, utiliza una enmienda para corregirla.

![Agenda del comité con propuestas, asuntos y controles para preparar una votación o postergarla](imagenes/comite.png)

*Si el acuerdo genera trabajo, comprueba qué acción lo ejecutará, quién responde y en qué fecha. Las delegaciones del oficial se gestionan en Suplencias.*

## Conservar un corte y emitir el informe

Un diagnóstico se actualiza al consultar el sistema. Un corte permite volver a las cifras y referencias que se conservaron durante una revisión. Si necesitas acreditar el avance de acciones en una fecha, conserva el corte en ese momento. La fecha del diagnóstico se aplica según la vigencia y el historial disponibles.

1. Ve a **Gobierno → Revisión de dirección**. Busca por auditoría, país o sociedad y pulsa **Abrir auditoría**. Si falta el expediente, consulta cómo [registrar una auditoría](07-incidentes.md#preparar-una-auditoría-y-limitar-la-lectura-externa).
2. Elige **Fecha de corte**, **Marco** y **Alcance**. Pulsa **Actualizar diagnóstico**. Revisa las brechas y abre las referencias de los controles o las evidencias.
3. Cuando las cifras y el alcance sean los correctos, pulsa **Conservar corte**. Comprueba el responsable, la fecha y el instante de captura.
4. Para explicar la evolución, elige un corte y usa **Comparar con**. Si cambia el método, la escala o el alcance, revisa las diferencias por separado. Pasar de tres a cuatro sociedades cubiertas sobre cinco supone pasar del 60 al 80 %, una mejora de 20 puntos porcentuales.
5. Con permiso de gestión, abre **Indicadores e informes** en el corte guardado. Ordena las métricas, ajusta los objetivos y umbrales y pulsa **Guardar indicadores**.
6. Elige la **Plantilla** de auditoría, comité o dirección y el **Formato** Word o PDF. Pulsa **Emitir informe** y comprueba la descarga en el historial. Un corte parcial impide emitir o entregar el informe completo. Revisa qué fuentes dejaron de estar disponibles.

![Diagnóstico de una auditoría con filtros, referencias de controles y la opción Conservar corte](imagenes/revision-direccion.png)

*Revisa el diagnóstico antes de conservarlo. Al recuperar el corte, el sistema vuelve a comprobar los permisos de sus referencias.*

## Revisar sugerencias antes de emitir el informe

1. Si la organización habilitó la [asistencia local](11-integraciones.md#autorizar-una-aplicación-local-y-compartir-un-fragmento), autoriza únicamente los fragmentos necesarios. Para un informe, elige el corte y comprueba su identificador. Para cotejar versiones, usa la revisión y la versión o decisión de control de la misma empresa que quieres comparar.
2. Abre las referencias de cada sugerencia y comprueba la conclusión con el original. Corrige el texto y registra tu decisión. Una propuesta sin fuente queda fuera de la aprobación.
3. Antes de emitir el informe, marca **Incorporar conclusión revisada y su fuente** para cada conclusión aceptada que quieras incluir. Comprueba el archivo emitido. Los acuerdos de dirección se registran por separado.

## Cerrar un compromiso de dirección

1. Selecciona un corte completo. En **Actas y compromisos** revisa los acuerdos previos y despliega **Formalizar revisión del corte**. Completa los apartados, incluidas las decisiones y los recursos acordados. Revisa el contenido y pulsa **Confirmar y formalizar acta**. Para corregir un acta cerrada, abre el acta, escribe la enmienda y pulsa **Registrar enmienda**.
2. Selecciona **Acta de origen** y **Acción existente**, escribe el **Acuerdo** y pulsa **Vincular acuerdo**. Comprueba el responsable, el plazo y el avance.
3. Cuando la acción alcance el 100 %, comprueba que tenga evidencia vigente vinculada. Escribe el identificador de esa versión en **Versión de evidencia de cierre** y pulsa **Cerrar acuerdo**. Comprueba que figure como cerrado.

![Flujo del diagnóstico al corte, con una revisión de integridad antes de emitir el informe y hacer seguimiento](diagramas/direccion.svg)

*Si faltan fuentes, revisa el alcance y los permisos. Conserva un nuevo corte cuando proceda para que el original siga disponible.*

## Investigar una operación en la bitácora

1. Con permiso de consulta, abre **Gobierno → Bitácora**. Filtra por evento, ID de usuario, tipo de objeto o ID del objeto. Usa juntos el tipo y el número para distinguir registros de módulos diferentes.
2. Pulsa **Filtrar**. Ordena por una cabecera y abre la fila con la flecha para consultar autor, fecha, resultado y cambios disponibles. Puedes filtrar desde un evento o consultar el historial del objeto.
3. Usa **Anterior** y **Siguiente**. Las páginas mantienen el límite de la consulta original para que las lecturas posteriores no dupliquen entradas. Para incluir eventos más recientes vuelve a aplicar los filtros. Ordenar conserva los filtros ya aplicados y deja en edición cualquier cambio pendiente.

![Bitácora con filtros de evento, usuario y objeto y cabeceras de orden](imagenes/bitacora.png)

*Apunta el identificador del registro, el autor y la hora si necesitas pedir una revisión interna.*

## Reconstruir un cambio inesperado

Abre **Gobierno → Bitácora → Eventos del sistema**. La consulta requiere permiso corporativo de bitácora. El OSI puede ver las diferencias autorizadas y el rol de conexión. Un lector delegado recibe metadatos. El perfil de auditor de expedientes conserva su alcance asignado.

1. Elige **Señal de revisión → Con señal** y pulsa **Filtrar**. Para investigar un cambio concreto, limpia ese filtro e indica el tipo de objeto, su ID y la operación. Por ejemplo, busca `actions` y `data.update` para revisar un cambio de avance.
2. Despliega la fila. Revisa el ID de cuenta, la hora con zona, el origen y el resultado. En **Cambios registrados** compara **Antes** y **Después**. Los campos que muestran **Valor reservado** cambiaron, pero su contenido queda protegido.
3. Pulsa **Seguir correlación** para ver la petición, las modificaciones asociadas y el evento funcional, cuando exista. Si alguien envió un identificador de actor, **Identidad enviada por el cliente** indica que el servidor lo descartó. Comprueba el resultado de `request.completed` para saber cómo terminó la petición.
4. Usa **Ver historial del objeto** para comprobar si hubo cambios posteriores. Una intervención sin contexto de aplicación puede proceder de mantenimiento o de una carga autorizada. Contrasta el rol de conexión y la hora con la ventana de trabajo.
5. Conserva el número del evento, la correlación y los identificadores del registro. Si hay una discrepancia, solicita la comprobación del historial y preserva la evidencia antes de corregir los datos.

## Consultar como Dirección

Con **Dirección (P02)** entra a **Resumen** y abre **Indicadores**. Comprueba la empresa seleccionada. La ficha de origen y cada detalle conservan sus propios permisos. Para crear un indicador, cambiarlo o registrar una medición pide al OSI la operación correspondiente. La revisión por dirección tiene una autorización propia, adicional a la consulta de auditorías.

---

[← Debida diligencia](08-terceros.md) · [Índice del manual](README.md) · [Capacitación, cambios y privacidad →](10-operaciones.md)
