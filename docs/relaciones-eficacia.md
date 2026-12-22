# Relaciones y eficacia en Tayka GRC

En **Activos y riesgos → Relaciones y eficacia** se puede seguir una dependencia hasta los registros que necesitan atención. El acceso a un origen y a cada destino se comprueba por separado.

## Explorar un cambio

1. En **Mapa de impacto** busca un elemento por tipo o nombre y elige una sociedad si necesitas acotar el recorrido.
2. Selecciona el origen. Cada resultado muestra la ruta, el motivo del vínculo y los datos visibles de la sociedad y del responsable. Abre otra rama desde el resultado o vuelve a la ficha del módulo de origen.
3. Ante un respaldo vencido, comprueba la verificación del control para la sociedad y para el grupo. Una versión vencida puede coexistir con otra suficiente. El dato de implementación y la evaluación residual mantienen sus valores hasta que se registren nuevas decisiones.

El mapa sigue los vínculos en ambos sentidos. Presenta la ruta más corta a cada destino visible y evita ciclos. Los servicios del proveedor se separan por sociedad. El contrato y sus vínculos explícitos permiten continuar hasta el servicio interno. Dos nombres iguales no acreditan una dependencia.

## Resolver una prueba no conforme

Una prueba aprobada puede contener pasos fallidos. La aprobación acredita la revisión del resultado técnico. En **Correcciones** comprueba los pasos fallidos y vincula una acción abierta de la misma sociedad o crea una con responsable y plazo. Puedes vincular la misma acción a los riesgos correspondientes en el módulo de acciones. El efecto se evalúa en cada riesgo.

1. Registra la investigación de la causa, sus preguntas e hipótesis, la conclusión que puedas sostener y el documento que la respalda.
2. Registra la ejecución de la medida. La acción queda al 99 % hasta la comprobación independiente. El avance ordinario de Acciones también protege este cierre.
3. Otra persona autorizada consigna el criterio, el resultado y el respaldo. La verificación favorable cierra la corrección. Si la medida falla o se acredita una reincidencia, se reabre manteniendo la traza anterior.

## Revisiones

| Objeto | Decisión y seguimiento |
| --- | --- |
| Excepción | Revisa la vigencia, las condiciones y el control compensatorio de la sociedad. Si falta verificación del respaldo o se acerca la revisión, el oficial recibe un aviso. La excepción conserva la vigencia acordada. |
| Acción vencida | El oficial consulta las gestiones anteriores y registra si escala la acción, con motivo y destinatario autorizado. Al escalar se envía un único aviso por acción, destinatario y vencimiento. La fecha comprometida se conserva. |
| Servicio de proveedor | Cada relación activa se evalúa por separado. Registra el criterio, el resultado, su respaldo y la siguiente fecha. Asocia una acción de mejora cuando corresponda. El fin del servicio detiene las convocatorias y conserva su historial. |
| Campaña de accesos | El oficial inicia la campaña con una fecha de próxima revisión. Se conserva una copia de las concesiones explícitas vigentes, con acción, recurso, ámbito y fechas. El revisor decide mantener, modificar o retirar. Los cambios se ejecutan por el flujo de accesos. Para una modificación, retira la concesión anterior e indica el número de la nueva concesión aprobada para el mismo titular y recurso. La baja sigue pendiente si otra concesión equivalente mantiene el acceso. Nadie decide sus propios permisos. El comité revisa los del oficial. |

**Criterios iniciales de planificación.** Para la primera reevaluación se cuentan 90 días desde el inicio en criticidad alta o crítica, 180 en media y 365 en los demás casos. Sin inicio registrado se solicita revisión hoy. La fecha indicada en la última evaluación tiene prioridad y se respeta el fin del servicio. Scheduler ejecuta `tayka:revisiones` a las 08:00. El aviso de revisión de excepciones y servicios se anticipa siete días. Las campañas se recuerdan en su fecha. Para ejecutar el cálculo a demanda usa `just artisan tayka:revisiones`.

## Conservar la experiencia

En **Lecciones** registra el contexto, resultado y recomendación del incidente, acción o auditoría, con su acción de mejora en la misma empresa. Consulta las lecciones previas que siguen disponibles. Cada nueva revisión conserva su autoría.

En **Cuestionarios** revisa las propuestas del [asistente local](asistencia-local.md), sus fragmentos y fuentes. La respuesta sigue siendo un borrador privado. Comprueba que las versiones estén vigentes y usa el flujo de debida diligencia para autorizar la respuesta y la entrega al tercero.
