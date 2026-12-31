# 02 · Organización y accesos

Para incorporar a alguien, crea su ficha, asígnale el trabajo que desempeñará y decide si necesita entrar en Tayka GRC. La ficha identifica a la persona, la cuenta le permite iniciar sesión y los permisos determinan qué operaciones puede realizar. Puedes mantener una ficha sin cuenta.

## Identificar quién debe intervenir

- **Administración técnica** mantiene el directorio y las cuentas. Para modificar los accesos de otra persona, solicita la intervención del OSI.
- **Oficial de seguridad (OSI)** mantiene el SGSI. Es el único que administra roles, perfiles, permisos, asignaciones de acceso y campañas. También revisa y decide las solicitudes ordinarias de otras personas.
- **Integrante del comité** participa en las decisiones que requieren votación.
- Si solo necesitas consultar tus propios permisos, abre **Mis accesos**. Revisa tus roles, las solicitudes y las fechas de vigencia.

## Registrar sociedades y configurar el grupo

Necesitas administrar la organización. Puedes registrar una empresa o agregar varias y gestionarlas como grupo. Prepara las razones sociales y acuerda quién custodiará los documentos comunes.

1. En **Organización → Empresas**, usa **Buscar empresa**. Si falta una sociedad, pulsa **Registrar empresa**, completa **Razón social** y **País** y pulsa **Guardar empresa**.
2. Abre **Configurar SGSI**. Si existe un grupo, marca **Usar un grupo empresarial** y escribe el **Nombre del grupo**. El nombre debe ser distinto de las razones sociales. Si trabajas sin grupo, deja la casilla desmarcada y pasa al paso 4.
3. Elige **Una empresa custodia los documentos del grupo** y selecciona la empresa que administrará los documentos nuevos. Sus permisos y reglas de revisión se aplicarán a esas altas. Si necesitas elegir la sociedad en cada alta documental, selecciona **Elegir la empresa en cada documento**.
4. Pulsa **Guardar configuración**. Si activaste el grupo, comprueba su nombre en el panel y en Controles. El grupo abarca las empresas autorizadas en ambas modalidades de custodia. Los documentos anteriores conservan su sociedad y cada persona sigue viendo solo los registros autorizados.

## Declarar el alcance y registrar un servicio compartido

Para gestionar la declaración necesitas permisos de gestión de controles sobre toda la organización. Si trabajas sin grupo, pasa directamente al paso 3.

1. Desde **Empresas**, abre **Gestionar la declaración de alcance del grupo**. Pulsa **Crear declaración** o **Nueva versión**, revisa el texto y las sociedades incluidas y pulsa **Guardar declaración**.
2. Si solicitas certificación, tramítala con la certificadora y usa **Registrar solicitud de certificación** para dejar constancia. Al recibir la emisión, pulsa **Registrar certificado** y consigna referencia, organismo y fechas. Comprueba qué sociedades cubre el certificado vigente. Incorporar una filial a la declaración no amplía el certificado anterior.
3. En **Cumplimiento → Controles → Marcos y alcances**, pulsa **Crear alcance**. Comprueba las sociedades, describe el servicio, período, procesos, partes interesadas y necesidades. Pulsa **Guardar alcance**.
4. En **Registrar aplicabilidad**, elige el alcance y la edición del control. Señala la decisión, el cargo y la fecha de revisión. Justifica también las exclusiones y pulsa **Guardar decisión**.

Cada empresa conserva sus evaluaciones y evidencias. Si el grupo propuesto está incompleto, revisa la última declaración. Para identificar qué empresas usan un servicio externo, consulta [las empresas usuarias de un servicio](03-inventario.md#registrar-un-proveedor-y-sus-empresas-usuarias).

## Crear una ficha y habilitar la cuenta

![Directorio de Personas y cuentas con el detalle de la ficha seleccionada](imagenes/organizacion.png)

*Comprueba el nombre y la situación de la cuenta antes de iniciar otra alta.*

1. En **Organización → Personas y cuentas**, busca a la persona. Si falta, pulsa **Crear ficha**, indica su nombre completo y, si corresponde, contacto y empresa contratante. Pulsa **Guardar ficha**.
2. Si necesita entrar, selecciona **Crear cuenta**. Completa **Correo de acceso** y **Contraseña inicial** con al menos 14 caracteres y un máximo de 72 bytes. Pulsa **Guardar cuenta**.
3. Entrega la contraseña por un canal seguro. La persona deberá cambiarla al entrar. Como OSI, comprueba **Roles de la cuenta** y abre **Ver solicitudes de acceso** para revisar sus autorizaciones. La cuenta nueva comienza sin perfiles asignados.

Si pierde el segundo factor, abre **Seguridad y baja → Restablecer TOTP** cuando estés autorizado. Al confirmar se cierran las sesiones y se invalidan el factor y los códigos de recuperación anteriores.

## Asignar un cargo y cambiar de titular

1. Como oficial, abre **Organización → Áreas y cargos**. Crea el área con **Nueva área**. En **Cargos → Nuevo cargo**, escribe el nombre y las **Funciones del cargo**. Despliega **Actividades del SGSI** para seleccionar una función reutilizable o crearla con **Nueva función**. Pulsa **Guardar**.
2. En **Organización → Asignaciones → Asignar titular**, elige empresa de ejercicio, área, cargo, función y persona. La empresa puede diferir de la contratante.
3. Define inicio y fin en UTC. Si dejas ambos vacíos, empieza ahora y continúa hasta el cierre. Pulsa **Guardar asignación** y verifica el período en **Historial de asignaciones**.
4. Para un relevo, pulsa **Cambiar titular**, elige a la nueva persona, indica el inicio y pulsa **Confirmar cambio**. Si el puesto queda vacante, usa **Finalizar asignación**. Para una asignación futura, usa **Cancelar asignación**.

El inicio cuenta y el instante de término queda fuera de la vigencia. Revisa los permisos de ambas cuentas tras el relevo.

## Distribuir responsabilidades y resolver vacantes

![Matriz RACI con las actividades por fila y los cargos por columna](imagenes/organizacion-raci.png)

*En cada fila, R identifica al cargo que ejecuta y A al que responde por el resultado.*

### Corregir los cargos del inventario

En **Organización → Responsabilidades → Matriz RACI**, el OSI ve una fila **Inventario** por activo, proceso y proveedor, incluso si faltan cargos. Cada proveedor figura una sola vez, con independencia del número de empresas usuarias, servicios y contratos.

1. Busca por nombre, empresa o cargo. También puedes filtrar por **Tipo de elemento**. Marca **Solo por revisar** para localizar fichas y actividades vigentes donde el mismo cargo tiene R y A. Las asignaciones antiguas se conservan hasta que las corrijas.
2. En la fila **Inventario**, pulsa **Cambiar responsables**. Comprueba el tipo, el número y el nombre de la ficha. Selecciona **R · Custodio** y **A · Propietario**. Elige cargos distintos. Puedes intercambiarlos antes de guardar.
3. En activos se requieren R y A. En procesos puedes dejar el custodio **Sin asignar**. En proveedores ambos son opcionales. La matriz señala si falta el custodio o el propietario.
4. En **C · Se consulta**, busca uno o varios cargos. Pulsa la casilla, el nombre o el espacio libre del bloque para marcar o desmarcar cada cargo. Puedes hacer lo mismo en las listas de informados y excepciones. Con el teclado, usa **Espacio** para cambiar la selección y **Escape** para cerrar la lista. También puedes retirar un cargo con la cruz junto a su nombre. En las fichas de inventario puedes dejar C e I sin asignar. Elige el alcance de **I · Se informa** según se explica a continuación.
5. Pulsa **Guardar responsabilidades**. Verás las letras en las columnas de los cargos elegidos. R y A también se actualizan en Inventario. Las actividades manuales conservan su propio reparto. Si corriges una coincidencia con **Solo por revisar** activo, la fila desaparece del filtro. Desmárcalo para comprobar las letras en sus nuevas columnas.
6. Si alguien modificó los cargos mientras editabas, cierra el diálogo, actualiza la matriz y comprueba la distribución actual antes de repetir el cambio.

### Informar a todos los demás cargos

Cada activo, proceso, proveedor o actividad tiene su propio reparto. En **Cambiar responsables** o **Nueva actividad**, elige una opción en **I · Se informa**.

| Opción | Qué hacer | Si se crea un cargo |
| --- | --- | --- |
| **Sin asignar** | Deja la fila sin destinatarios. | El cargo queda sin I. |
| **Cargos específicos** | En **Cargos a los que se informa**, busca y marca uno o más cargos. | La lista conserva solo los cargos elegidos. |
| **Todos los demás cargos** | En **Excepto estos cargos**, marca a quienes deban quedar fuera. | El cargo nuevo se incorpora automáticamente. |

1. Comprueba los nombres y el total antes de pulsar **Guardar responsabilidades**. Los cargos con R, A o C quedan fuera del reparto de I. Puedes guardar la regla general aunque hoy la lista esté vacía.
2. Para excluir a alguien directamente de una distribución general, pulsa su **I** en la matriz. Revisa el cargo y cuántos quedarán. Confirma con **Excluir cargo** o pulsa **Cancelar** para mantener la lista.
3. Comprueba que su celda diga **Excluido**. Para reincorporarlo, abre **Cambiar responsables**, retíralo de **Excepto estos cargos** y guarda. La excepción afecta solo a esa fila.

Por ejemplo, en una organización con ocho cargos, asignas uno a R, otro a A y dos a C. Si excluyes a un cargo más, quedan tres con I. Al incorporar un noveno cargo, pasan a ser cuatro. Las versiones cerradas de actividades conservan el reparto del momento de cierre.

La I identifica a quién corresponde informar. Para obtener constancia de lectura de una política, elige **Requerir confirmación** en **Confirmación de lectura** al [definir los destinatarios del documento](05-documentos.md#definir-quién-podrá-leer-y-quién-debe-confirmar). Guardar la matriz por sí solo no envía avisos ni acredita la lectura.

### Asignar una actividad manual

Para distribuir una tarea específica, puedes crear una actividad independiente del inventario.

![Nueva actividad con los cargos CFO y Finanzas marcados en la lista de consulta](imagenes/selector-cargos.png)

*Cada bloque funciona como una casilla. Las etiquetas bajo la lista muestran a quiénes se consultará, incluso si filtras por otro cargo.*

1. Pulsa **Nueva actividad**, elige un activo, proceso, proveedor o cliente y describe la tarea.
2. Elige cargos distintos para quien ejecuta **R** y quien responde por el resultado **A**. Selecciona al menos un cargo en **C**. La asignación de **I** es opcional. Para procesos, revisa la propuesta de custodio en R y propietario en A. Pulsa **Guardar responsabilidades**.
3. Si la actividad ya existe, usa **Cambiar responsables**. Activa **Incluir historial** para verificar el reparto anterior. Si otra persona ya modificó la actividad, revisa la versión vigente antes de editarla de nuevo. Al cambiar la ficha de inventario, las actividades manuales conservan sus asignaciones y versiones.
4. En **Reasignar responsabilidades**, resuelve **Cargos sin titular** con **Asignar titular**. En **Responsabilidades por reasignar**, abre el registro de origen o pulsa **Ir a la matriz** y confirma el cargo. Vuelve a comprobar los pendientes.

## Elegir el perfil adecuado

Como OSI, abre **Organización → Accesos → Perfiles**. Usa **Buscar perfil** y el filtro de estado para localizar una versión. Despliega **Permisos** para revisar las operaciones y sus condiciones. Las cabeceras permiten ordenar en ambos sentidos.

| Perfil inicial | Uso previsto |
| --- | --- |
| P01 · OSI | Mantener el SGSI y administrar los accesos de la organización. Corresponde al rol protegido de oficial. |
| P02 · Dirección | Consultar el resumen, las perspectivas y los indicadores autorizados. |
| P03 · Responsable de controles | Evaluar y probar controles, reutilizar resultados y consultar o crear solicitudes de evidencia. |
| P04 · Gestor de riesgos | Registrar y actualizar riesgos, evaluarlos, simular, tratar y tramitar excepciones. |
| P05 · Responsable de acciones | Revisar acciones, registrar causas y avances y aportar respaldos. |
| P06 · Auditor | Consultar durante un plazo definido el expediente habilitado de una auditoría. Solo permite lectura. |

**P01 y P06 son perfiles protegidos.** Usa **Asignar** para iniciar el trámite correspondiente. Las plantillas P02 a P05 se pueden asignar directamente o duplicar para adaptar sus permisos. Los roles de soporte técnico y comité conservan sus funciones específicas.

## Crear un perfil y mantener sus versiones

1. Pulsa **Nuevo perfil**. Escribe un nombre único para el perfil y describe la **Finalidad**. Si prefieres partir de una versión publicada, pulsa **Duplicar** en su ficha, dale otro nombre, guarda la copia y abre **Editar borrador**. Las personas y fechas del original quedan fuera de la copia.
2. Filtra los permisos por **Área** o escribe una acción, recurso o código en **Buscar permiso**. Marca las operaciones necesarias. Activa **Solo seleccionados** para comprobar la lista y los alcances compatibles.
3. Revisa los requisitos pendientes. Pulsa **Agregar requisitos** si corresponde o desmarca las operaciones que los exigen. Por ejemplo, para delegar la actualización de un curso concreto, selecciona **Versionar material y evaluación** y añade **Consultar curso y avance**.
4. Pulsa **Guardar borrador** para continuar más tarde. Si alguien guardó otra revisión mientras editabas, compara ambas listas antes de decidir si utilizas tu edición. Cierra el formulario y vuelve a abrir el borrador para partir de la última revisión.
5. Pulsa **Publicar**, revisa los permisos añadidos y retirados y comprueba las solicitudes afectadas. Pulsa **Confirmar publicación**. Cada persona necesita una asignación aprobada para utilizar el perfil.

Para modificar un perfil personalizado publicado, usa **Nueva versión**. Las concesiones vigentes o programadas conservan la versión aprobada. Las solicitudes pendientes de la versión anterior quedan en **Requiere nueva solicitud**. Para dejar de ofrecer un perfil, pulsa **Retirar** y **Confirmar retiro**. Consulta **Historial de versiones** y revisa cada concesión para reemplazarla o revocarla cuando corresponda.

## Solicitar, decidir y revocar accesos

![Recorrido de una solicitud desde la aprobación o el rechazo hasta la vigencia y la revisión del permiso](diagramas/accesos.svg)

*El rechazo cierra la solicitud. Tras la aprobación, comprueba si falta verificar la concesión o esperar a que empiece su vigencia.*

1. En **Organización → Accesos → Solicitudes**, pulsa **Solicitar acceso**. Elige una cuenta activa y el **Tipo de acceso**. Para un perfil, selecciona la versión publicada. Para un permiso individual, busca la operación y comprueba que sus requisitos estén concedidos durante todo el período.
2. Elige el **Alcance** más limitado que sirva para la tarea. **Empresa** cubre una sociedad. **Registro** exige la empresa y el número de la ficha correspondiente. Para dos sociedades puedes preparar dos solicitudes independientes. **Todas las empresas** exige confirmar que abarca las actuales y futuras.
3. Indica el inicio en UTC y una fecha de término posterior, o marca **Sin fecha de término** cuando esté disponible. Los roles globales son indefinidos. Para **P06 · Auditor** selecciona **Registro**, empresa y auditoría e indica ambas fechas dentro del período permitido. Elige una cuenta compatible con la consulta exclusiva de auditoría.
4. Explica el **Motivo**. Para perfiles y permisos, pulsa **Vista previa**. Revisa qué permisos serían nuevos, cuáles se repiten y qué condiciones o bloqueos existen. La consulta conserva los accesos actuales. Pulsa **Registrar solicitud** cuando estés conforme.
5. Filtra por cuenta y revisa el alcance. Elige **Aprobar** o **Rechazar** y pulsa **Confirmar decisión**. Tras el arranque, los cambios de P01 o de los privilegios de un OSI pasan al comité. El beneficiario queda excluido de la aprobación, verificación y votación. Antes de retirar al último OSI, habilita un relevo.
6. Si incluiste un enlace de Slack, la aprobación deja la solicitud **Pendiente de verificación**. Comprueba la concesión efectiva, pulsa **Verificar concesión** y documenta el fundamento.
7. Comprueba si figura **Concedida** o **Programada**. El acceso autorizado comienza en el instante inicial y cesa al llegar al término, en UTC. Para retirar una concesión, pulsa **Revocar**, justifica y confirma. Para un rol, inicia una solicitud con **Retirar rol**.

Para cambiar de perfil o versión, pulsa **Reemplazar** en la solicitud original. La cuenta y el alcance se conservan. Elige la nueva versión, compara los permisos y registra las fechas y el motivo. Tramita su aprobación. Si el cambio queda programado, la concesión original mantiene su vigencia hasta el reemplazo, siempre que siga activa.

En **Mis accesos**, usa **Buscar origen o permiso** y despliega **Ver permisos**. Revisa el origen, la empresa o registro y la vigencia de cada autorización. Una operación puede seguir disponible tras una revocación si otro perfil o permiso vigente también la concede.

![Solicitudes de acceso organizadas por cuenta, permiso, vigencia y estado](imagenes/accesos.png)

*Comprueba el número de solicitud y la empresa antes de confirmar una decisión.*

## Tramitar un traslado o una baja

1. Si la persona cambia de empresa dentro de la organización, usa **Trasladar** en la ficha y pulsa **Confirmar empresa**. Conserva sus cargos y permisos vigentes. Ajusta las asignaciones necesarias.
2. En **Accesos → Revisiones**, abre **Ver solicitudes**, tramita los cambios y usa **Registrar revisión**. Escribe la conclusión y pulsa **Confirmar revisión**.
3. Si deja la organización, abre **Seguridad y baja → Dar de baja** en su ficha, explica el motivo y pulsa **Confirmar baja global**. Se cierran sesiones y se revocan permisos y suplencias en todas las empresas. Revisa las vacantes y los pendientes. El historial conserva la autoría.

## Programar una suplencia del oficial

1. En **Gobierno → Comité → Suplencias**, abre **Registrar suplencia**. Elige suplente, fechas UTC y permisos de gestión. Pulsa **Programar suplencia**.
2. En una emergencia, el comité indica el oficial impedido y el plazo y pulsa **Solicitar votación unánime**. El impedido queda excluido. Si el candidato integra el comité, la suplencia queda pendiente y sin activar.
3. Revisa estado y fechas. Si termina antes, usa **Revocar suplencia**. Consulta **Informes de suplencia** para retomar los pendientes.

## Recertificar permisos

1. Como oficial, abre **Accesos → Campañas de revisión de accesos**. Indica nombre y próxima revisión y pulsa **Abrir campaña**.
2. Revisa el perfil, la versión, el alcance y los permisos al abrir la campaña. Elige **Mantener**, **Modificar** o **Revocar**, fundamenta y pulsa **Registrar decisión**. Para otra cuenta OSI usa **Proponer al comité** y consulta el asunto. Otro OSI debe iniciar la revisión de tus propios accesos.
3. Ejecuta los cambios en **Accesos**. La decisión por sí sola conserva el permiso. Vuelve a la campaña y pulsa **Comprobar permiso efectivo**. Para modificaciones, indica el número de la nueva concesión aprobada. Si aparecen otras concesiones que mantienen el permiso, revisa sus alcances antes de comprobar el retiro. Verifica que aparezca **Comprobado**.

---

[← Primeros pasos y trabajo diario](01-primeros-pasos.md) · [Índice del manual](README.md) · [Inventario y dependencias →](03-inventario.md)
