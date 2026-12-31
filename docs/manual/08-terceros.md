# 08 · Debida diligencia

En **Terceros → Debida diligencia** (`/terceros`) puedes responder un cuestionario recibido o preparar preguntas para un tercero. Necesitas permisos sobre la empresa y los registros que utilices. El oficial revisa las respuestas y autoriza cada paquete. La persona designada realiza el envío y confirma la entrega.

![Cuestionarios de debida diligencia disponibles para revisar su estado](imagenes/terceros.png)

*Comprueba el tercero, el período y la versión antes de preparar respuestas o recuperar una entrega.*

## Crear un cuestionario o repetir una solicitud

1. Pulsa **Crear cuestionario**. Elige **Recibido de un tercero** si te corresponde responder o **Solicitado a un tercero** si estás preparando la solicitud.
2. Completa título, empresa, tercero, alcance e inicio y fin del período. Delimita qué servicio se revisa, por ejemplo «Reservas en línea».
3. Escribe una pregunta por línea. Separa el código y el texto con una barra vertical, por ejemplo `A01 | ¿Cada cuánto se revisan los accesos?`. Usa códigos únicos. El campo admite hasta 500 preguntas y 100 000 caracteres en total. Pulsa **Crear borrador**.
4. Para repetir una solicitud, abre la anterior y pulsa **Preparar nueva versión**. Deja las preguntas vacías para copiarlas todas o pega la lista actualizada. Conserva los códigos para comparar versiones. En **Respuestas**, revisa las preguntas **Iguales**, **Nuevas** y **Modificadas**. Las respuestas recuperadas quedan pendientes de confirmación.

## Distribuir las preguntas y confirmar respuestas

1. Abre **Asignar al área y fijar plazo** en la pregunta. Elige área, cargo y fecha. Pulsa **Asignar y avisar**. Si falta un cargo, revisa la asignación vigente de sus titulares en esa empresa y área y sus permisos sobre terceros.
2. En **Preparar respuesta**, redacta el texto o elige **Usar como borrador** sobre una sugerencia de la biblioteca. Comprueba que la información siga vigente y que los controles y respaldos correspondan a la empresa.
3. Si necesitas comparar una cifra, completa **Dato comparable opcional** y **Valor para el período**. Usa siempre el mismo nombre y unidad para la misma medida.
4. Pulsa **Confirmar respuesta**. Comprueba que aumente el contador. En **Revisión**, usa **Ver pendientes** para localizar las preguntas que faltan.
5. Si la respuesta implica una mejora, abre **Vincular un compromiso a una acción**. Selecciona una acción o crea una indicando cargo y plazo interno. Registra la fecha acordada con el tercero y pulsa **Registrar compromiso**. Para la misma acción y destinatario, respeta la fecha ya registrada.

## Revisar el conjunto y conservar respuestas reutilizables

1. Si eres oficial, abre **Revisión** cuando estén confirmadas todas las respuestas. Aclara las diferencias entre valores de la misma empresa, alcance y período. Usa **Editar respuesta** si detectas un error.
2. Pulsa **Confirmar revisión y bloquear respuestas**. Comprueba la fecha de revisión. Si necesitas corregir algo después, prepara otra versión.
3. Para reutilizar una respuesta revisada, abre **Añadir respuesta a la biblioteca**, elige el ámbito y el cargo responsable de revalidarla. Pulsa **Aprobar para la biblioteca**. Si vence un respaldo, revisa su sustituto y vuelve a aprobar la respuesta actualizada.

## Autorizar un paquete con la información necesaria

1. Como oficial, abre **Entregas** en el cuestionario revisado. Elige un perfil del destinatario o pulsa **Crear perfil del destinatario**. Dale un nombre, autoriza los campos imprescindibles y revisa **Excluir requisitos** y **Excluir archivos**.
2. Escribe un término por línea para ocultarlo en el índice y las copias de texto UTF-8. **Los PDF, imágenes y archivos de Office requieren revisión aparte.** Excluye los que contengan datos que deban ocultarse o prepara una copia revisada y aprobada. Pulsa **Guardar perfil**.
3. Abre **Preparar paquete ZIP**. Confirma perfil, destinatario y persona encargada del envío. Los adjuntos admiten hasta 25 MiB en conjunto. Pulsa **Autorizar y generar ZIP**. El paquete queda en **Envío pendiente**.

![El oficial autoriza el ZIP. La persona designada lo revisa, lo entrega por el canal acordado y registra el envío con su fecha y hora en UTC.](diagramas/entrega.svg)

*El estado cambia a **Envío confirmado** cuando la persona designada registra la entrega.*

## Entregar el archivo y dejar constancia

1. Si eres la persona designada, pulsa **Descargar ZIP** con tu cuenta. Revisa `indice.json`, los adjuntos, las versiones y las ocultaciones. Si la descarga está bloqueada, pide al oficial que revise permisos y vigencia de los respaldos.
2. Entrega el paquete por el canal acordado con el tercero. Generar o descargar el ZIP deja el envío pendiente.
3. Abre **Confirmar entrega realizada**. Si hace falta, pulsa **Comprobar descarga**. Indica la fecha y hora reales del envío en UTC, desde la descarga hasta el momento actual. Marca la confirmación y pulsa **Registrar envío**.
4. Verifica **Envío confirmado**, la hora y el destinatario. Si posteriormente cambia un respaldo, revisa las entregas afectadas antes de preparar otra versión.

## Delegar tareas de terceros

El OSI puede crear un perfil para consultar los terceros y añadir las operaciones del cuestionario que correspondan al encargo. Verifica en **Mis accesos** si la asignación es corporativa o está limitada a una empresa. Cuando distribuyas una solicitud, comprueba el destinatario y la vigencia del envío. La respuesta del destinatario queda limitada a su solicitud. El acceso a un cuestionario tampoco habilita por sí solo la descarga de toda la biblioteca.

---

[← Incidentes, auditorías y continuidad](07-incidentes.md) · [Índice del manual](README.md) · [Panel, comité y revisión de dirección →](09-gobierno.md)
