# 02 · Organización y accesos

Para incorporar a alguien, crea su ficha, asígnale el trabajo que desempeñará y decide si necesita entrar en Tayka GRC. La ficha identifica a la persona, la cuenta le permite iniciar sesión y los permisos determinan qué operaciones puede realizar. Puedes mantener una ficha sin cuenta.

## Identificar quién debe intervenir

- **Administración técnica** gestiona el directorio y tramita solicitudes para otras cuentas. Necesita permisos funcionales para consultar expedientes.
- **Oficial de seguridad** administra cargos y responsabilidades, revisa permisos y resuelve solicitudes ordinarias de otras personas.
- **Integrante del comité** participa en las decisiones que requieren votación.
- Si solo necesitas consultar tus propios permisos, abre **Mis accesos**. Revisa tus roles, las solicitudes y las fechas de vigencia.

## Registrar sociedades y configurar el grupo

Necesitas administrar la organización. Prepara las razones sociales y acuerda quién custodiará los documentos comunes.

1. En **Organización → Empresas**, usa **Buscar empresa**. Si falta una sociedad, pulsa **Registrar empresa**, completa **Razón social** y **País** y pulsa **Guardar empresa**.
2. Abre **Configurar SGSI** y escribe el **Nombre del grupo**. Si hay una sola sociedad, puedes usar su nombre.
3. Elige **Sí, trabajar como grupo** y selecciona la empresa que administrará los documentos nuevos. Sus permisos y reglas de revisión se aplicarán a esas altas. Si necesitas elegir la sociedad en cada alta documental, selecciona **No, trabajar por empresa**.
4. Pulsa **Guardar configuración**. Comprueba el nombre y la empresa administradora. Los documentos anteriores conservan su sociedad y cada persona sigue viendo solo los registros autorizados.

## Declarar el alcance y registrar un servicio compartido

Para gestionar la declaración necesitas permiso de gestión de controles de todo el grupo.

1. Desde **Empresas**, abre **Gestionar la declaración de alcance del grupo**. Pulsa **Crear declaración** o **Nueva versión**, revisa el texto y las sociedades incluidas y pulsa **Guardar declaración**.
2. Si solicitas certificación, tramítala con la certificadora y usa **Registrar solicitud de certificación** para dejar constancia. Al recibir la emisión, pulsa **Registrar certificado** y consigna referencia, organismo y fechas. Comprueba qué sociedades cubre el certificado vigente. Incorporar una filial a la declaración no amplía el certificado anterior.
3. En **Cumplimiento → Controles → Marcos y alcances**, pulsa **Crear alcance**. Comprueba las sociedades, describe el servicio, período, procesos, partes interesadas y necesidades. Pulsa **Guardar alcance**.
4. En **Registrar aplicabilidad**, elige el alcance y la edición del control. Señala la decisión, el cargo y la fecha de revisión. Justifica también las exclusiones y pulsa **Guardar decisión**.

Cada empresa conserva sus evaluaciones y evidencias. Si el grupo propuesto está incompleto, revisa la última declaración. Para identificar qué empresas usan un servicio externo, consulta [Inventario y dependencias](03-inventario.md).

## Crear una ficha y habilitar la cuenta

![Directorio de Personas y cuentas con el detalle de la ficha seleccionada](imagenes/organizacion.png)

*Comprueba el nombre y la situación de la cuenta antes de iniciar otra alta.*

1. En **Organización → Personas y cuentas**, busca a la persona. Si falta, pulsa **Crear ficha**, indica su nombre completo y, si corresponde, contacto y empresa contratante. Pulsa **Guardar ficha**.
2. Si necesita entrar, selecciona **Crear cuenta**. Completa **Correo de acceso** y **Contraseña inicial** con al menos 14 caracteres y un máximo de 72 bytes. Pulsa **Guardar cuenta**.
3. Entrega la contraseña por un canal seguro. La persona deberá cambiarla al entrar. Comprueba **Roles de la cuenta** y abre **Ver solicitudes de acceso** para revisar sus autorizaciones.

Si pierde el segundo factor, abre **Seguridad y baja → Restablecer TOTP** cuando estés autorizado. Al confirmar se cierran las sesiones y se invalidan el factor y los códigos de recuperación anteriores.

## Asignar un cargo y cambiar de titular

1. Como oficial, abre **Organización → Áreas y cargos**. Crea el área con **Nueva área**. En **Cargos → Nuevo cargo**, escribe el nombre y las **Funciones del cargo**. Despliega **Actividades del SGSI** para seleccionar una función reutilizable o crearla con **Nueva función**. Pulsa **Guardar**.
2. En **Organización → Asignaciones → Asignar titular**, elige empresa de ejercicio, área, cargo, función y persona. La empresa puede diferir de la contratante.
3. Define inicio y fin en UTC. Si dejas ambos vacíos, empieza ahora y continúa hasta el cierre. Pulsa **Guardar asignación** y verifica el período en **Historial de asignaciones**.
4. Para un relevo, pulsa **Cambiar titular**, elige a la nueva persona, indica el inicio y pulsa **Confirmar cambio**. Si el puesto queda vacante, usa **Finalizar asignación**. Para una asignación futura, usa **Cancelar asignación**.

El inicio cuenta y el instante de término queda fuera de la vigencia. Revisa los permisos de ambas cuentas tras el relevo.

## Distribuir responsabilidades y resolver vacantes

![Matriz RACI con las actividades por fila y los cargos por columna](imagenes/organizacion-raci.png)

*Una misma columna puede reunir varias letras para una actividad.*

1. Abre **Organización → Responsabilidades → Matriz RACI**. Pulsa **Nueva actividad**, elige un activo, proceso, proveedor o cliente y describe la tarea.
2. Selecciona quién ejecuta **R**, quién responde por el resultado **A**, a quién consultas **C** y a quién informas **I**. Para procesos, revisa la propuesta de custodio en R y propietario en A. Pulsa **Guardar responsabilidades**.
3. Si la actividad ya existe, usa **Cambiar responsables**. Activa **Incluir historial** para verificar el reparto anterior.
4. En **Reasignar responsabilidades**, resuelve **Cargos sin titular** con **Asignar titular**. En **Responsabilidades por reasignar**, abre el registro de origen o pulsa **Ir a la matriz** y confirma el cargo. Vuelve a comprobar los pendientes.

## Solicitar, decidir y revocar accesos

![Recorrido de una solicitud desde la aprobación o el rechazo hasta la vigencia y la revisión del permiso](diagramas/accesos.svg)

*El rechazo cierra la solicitud. Tras la aprobación, comprueba si falta verificar la concesión o esperar a que empiece su vigencia.*

1. En **Organización → Accesos**, pulsa **Solicitar acceso**. Selecciona una cuenta activa, **Rol o recurso** y **Acción**. Los roles se aplican al grupo sin fecha de término.
2. Para permisos funcionales, limita empresa, registro y fechas UTC según corresponda. Para consultar una ficha concreta de Inventario, indica empresa, tipo y número de ficha. Explica el **Motivo** y pulsa **Registrar solicitud**.
3. Como oficial, filtra por cuenta y revisa el alcance. Elige **Aprobar** o **Rechazar** y pulsa **Confirmar decisión**. No puedes aprobar tu propio acceso. Fuera del arranque, las solicitudes sobre el rol o la cuenta de un oficial pasan al comité.
4. Si incluye un enlace de Slack, la aprobación deja la solicitud **Pendiente de verificación**. Comprueba la concesión efectiva antes de pulsar **Verificar concesión** y documenta el fundamento.
5. Comprueba si figura **Concedida** o **Programada**. Para retirar un permiso funcional, pulsa **Revocar**, justifica y confirma. Para un rol, tramita una solicitud con **Retirar rol**.

![Solicitudes de acceso organizadas por cuenta, permiso, vigencia y estado](imagenes/accesos.png)

*Comprueba el número de solicitud y la empresa antes de confirmar una decisión.*

## Tramitar un traslado o una baja

1. Si continúa en el grupo, usa **Trasladar** en la ficha y pulsa **Confirmar empresa**. Conserva sus cargos y permisos vigentes. Ajusta las asignaciones necesarias.
2. En **Accesos → Revisiones**, abre **Ver solicitudes**, tramita los cambios y usa **Registrar revisión**. Escribe la conclusión y pulsa **Confirmar revisión**.
3. Si abandona el grupo, abre **Seguridad y baja → Dar de baja** en su ficha, explica el motivo y pulsa **Confirmar baja global**. Se cierran sesiones y se revocan permisos y suplencias en todas las empresas. Revisa las vacantes y los pendientes. El historial conserva la autoría.

## Programar una suplencia del oficial

1. En **Gobierno → Comité → Suplencias**, abre **Registrar suplencia**. Elige suplente, fechas UTC y permisos de gestión. Pulsa **Programar suplencia**.
2. En una emergencia, el comité indica el oficial impedido y el plazo y pulsa **Solicitar votación unánime**. El impedido queda excluido. Si el candidato integra el comité, la suplencia queda pendiente y sin activar.
3. Revisa estado y fechas. Si termina antes, usa **Revocar suplencia**. Consulta **Informes de suplencia** para retomar los pendientes.

## Recertificar permisos

1. Como oficial, abre **Accesos → Campañas de revisión de accesos**. Indica nombre y próxima revisión y pulsa **Abrir campaña**.
2. Para cada concesión elige **Mantener**, **Modificar** o **Revocar**, fundamenta y pulsa **Registrar decisión**.
3. Ejecuta los cambios en **Accesos**. La decisión por sí sola conserva el permiso. Vuelve a la campaña y pulsa **Comprobar permiso efectivo**. Para modificaciones, indica el número de la nueva concesión aprobada. Verifica que aparezca **Comprobado**.

---

[← Primeros pasos y trabajo diario](01-primeros-pasos.md) · [Índice del manual](README.md) · [Inventario y dependencias →](03-inventario.md)
