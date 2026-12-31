# Impacto, correcciones y revisiones en sus fichas

Desde los registros de Inventario, Controles, Riesgos, Acciones, Incidentes y Auditorías puedes seguir un vínculo hasta los registros que necesitan atención. El acceso a un origen y a cada destino se comprueba por separado.

## Explorar un cambio

1. Abre el registro que quieres analizar y despliega **Mapa de impacto**. En Inventario, aparece dentro de [Explorar dependencias](manual/03-inventario.md#recorrer-dependencias-y-comprobar-el-impacto).
2. Cada resultado identifica la ruta autorizada y su motivo. Abre la ficha del resultado o elige **Explorar desde aquí** para continuar el recorrido.
3. Ante un respaldo vencido, comprueba el estado de verificación en cada alcance afectado. Una versión vencida puede coexistir con otra suficiente. El dato de implementación y la evaluación residual mantienen sus valores hasta que se registren nuevas decisiones.

El mapa sigue los vínculos en ambos sentidos. Presenta la ruta más corta a cada destino visible y evita ciclos. Los servicios del proveedor se separan por sociedad. El contrato y sus vínculos explícitos permiten continuar hasta el servicio interno. Dos nombres iguales no acreditan una dependencia.

## Resolver una prueba no conforme

Una prueba aprobada puede contener pasos fallidos. La aprobación acredita la revisión del resultado técnico. Desde **Medidas y pruebas**, abre el resultado de la prueba y despliega **Acción correctiva**. Vincula una acción abierta de la misma sociedad o crea una con responsable y plazo. Abre después la ficha de la acción para completar el seguimiento. Puedes vincular la misma acción a los riesgos correspondientes en el módulo de acciones. El efecto se evalúa en cada riesgo.

1. Registra la investigación de la causa, sus preguntas e hipótesis, la conclusión que puedas sostener y el documento que la respalda.
2. Registra la ejecución de la medida. La acción queda al 99 % hasta la comprobación independiente. El avance ordinario de Acciones también protege este cierre.
3. Otra persona autorizada consigna el criterio, el resultado y el respaldo. La verificación favorable cierra la corrección. Si la medida falla o se acredita una reincidencia, se reabre manteniendo la traza anterior.

```mermaid
flowchart TD
    accTitle: Cuándo se cierra una acción correctiva
    accDescr: Al registrar la ejecución, la acción alcanza el 99 %. Una persona independiente comprueba su eficacia. Si la medida falla se reabre al 0 %. Si funciona se cierra al 100 %.
    A["Investigar la causa"] --> B["Ejecutar la medida<br/>99 %"]
    B --> C["Verificación<br/>independiente"]
    C --> D{"¿Fue eficaz?"}
    D -->|Sí| E["Cerrar<br/>100 %"]
    D -->|No| F["Reabrir<br/>0 %"]
    F --> B
```

## Revisiones

En **Mi trabajo** aparecen los avisos operativos pendientes con acceso directo. Las excepciones se revisan desde la ficha del riesgo o del control compensatorio asociado. La reevaluación se encuentra bajo el servicio del proveedor, el escalamiento en la acción vencida y las campañas de revisión en **Organización → Accesos**.

| Objeto | Decisión y seguimiento |
| --- | --- |
| Excepción | Revisa la vigencia, las condiciones y el control compensatorio de la sociedad. Si falta verificación del respaldo o se acerca la revisión, el oficial recibe un aviso. La excepción conserva la vigencia acordada. |
| Acción vencida | El oficial consulta las gestiones anteriores y registra si escala la acción, con motivo y destinatario autorizado. Al escalar se envía un único aviso por acción, destinatario y vencimiento. La fecha comprometida se conserva. |
| Servicio de proveedor | Cada relación activa se evalúa por separado. Registra el criterio, el resultado, su respaldo y la siguiente fecha. Asocia una acción de mejora cuando corresponda. El fin del servicio detiene las convocatorias y conserva su historial. |
| Campaña de accesos | El oficial inicia la campaña con una fecha de próxima revisión. Se conserva una copia de las concesiones explícitas vigentes, con acción, recurso, ámbito y fechas. El revisor decide mantener, modificar o retirar. Los cambios se ejecutan por el flujo de accesos. Para una modificación, retira la concesión anterior e indica el número de la nueva concesión aprobada para el mismo titular y recurso. La baja sigue pendiente si otra concesión equivalente mantiene el acceso. Nadie decide sus propios permisos. El comité revisa los del oficial. |

**Criterios iniciales de planificación.** Para la primera reevaluación se cuentan 90 días desde el inicio en criticidad alta o crítica, 180 en media y 365 en los demás casos. Sin inicio registrado se solicita revisión hoy. La fecha indicada en la última evaluación tiene prioridad y se respeta el fin del servicio. Scheduler ejecuta `tayka:revisiones` a las 08:00. El aviso de revisión de excepciones y servicios se anticipa siete días. Las campañas se recuerdan en su fecha. Para ejecutar el cálculo a demanda usa `just artisan tayka:revisiones`.

## Conservar la experiencia

En la ficha del incidente, auditoría o acción, abre **Lecciones aprendidas** o el seguimiento de la acción. Registra el contexto, resultado y recomendación con una acción de mejora de la misma empresa. Consulta las lecciones previas que siguen disponibles. Cada nueva revisión conserva su autoría.

En **Debida diligencia**, abre la pregunta y despliega **Sugerencias del asistente** para consultar la propuesta y sus fuentes. La respuesta sigue siendo un borrador privado. Comprueba que las versiones estén vigentes y usa el flujo de debida diligencia para autorizar la respuesta y la entrega al tercero.
