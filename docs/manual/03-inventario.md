# 03 · Inventario y dependencias

Usa **Activos y riesgos → Inventario** para registrar lo que quieres proteger y los procesos que dependen de ello. En **Terceros** encontrarás proveedores, clientes, contratos e integraciones. Para crear o editar necesitas gestionar el inventario de la empresa. Las identidades compartidas de proveedores y clientes y las codificaciones requieren permisos de gestión del inventario de toda la organización.

## Preparar los tipos y códigos de activo

1. En **Inventario → Activos**, busca por nombre, código, tipo o cargo antes de crear una ficha. Si falta un tipo, abre **Codificaciones → Nueva codificación**.
2. Completa **Nombre del tipo** y **Prefijo** con un nombre descriptivo y de dos a seis letras para el código. Pulsa **Guardar codificación**. También puedes hacerlo desde el formulario del activo sin perder los datos escritos.
3. Selecciona el tipo en el alta. Comprueba el prefijo propuesto. Al guardar, el sistema añade el guion y el número del activo, como en **SIS-0042**.

Si una codificación ya está en uso, su nombre y prefijo quedan protegidos. Para dejar de ofrecerla en nuevas altas, entra en **Codificaciones → Editar**, desmarca **Disponible para seleccionar** y guarda.

## Registrar información, sistemas y procesos

Comprueba que la empresa y los cargos estén registrados. Si asignas propietario y custodio, elige cargos distintos. Si faltan cargos, consulta [cómo asignarlos](02-organizacion.md#asignar-un-cargo-y-cambiar-de-titular).

![Listado de activos con buscador, códigos, cargos y opciones de edición](imagenes/inventario.png)

*Busca por código para distinguir fichas con nombres parecidos y comprueba la empresa antes de editar.*

1. En **Activos → Nuevo registro**, elige **Empresa**, escribe el **Nombre** y asigna **Propietario (cargo)** y **Custodio (cargo)**. El propietario responde por el activo y el custodio se ocupa de su cuidado operativo.
2. Selecciona **Tipo**, **Sensibilidad** y **Criticidad**. Pulsa **Guardar registro** y busca el código generado.
3. Separa la información del sistema que la procesa. Por ejemplo, registra «Listado de pedidos» como **Información** y «Portal de pedidos» como **Sistema**. Más adelante podrás documentar el vínculo entre ambos.
4. En **Inventario → Procesos → Nuevo registro**, indica empresa, nombre y propietario. El custodio es opcional. Pulsa **Guardar registro** y revisa ambos cargos en la fila. La matriz RACI los propondrá al crear una actividad del proceso.

Si ves personas entre los activos, sus filas provienen de las asignaciones vigentes por empresa. Abre el nombre para consultar la ficha cuando tengas acceso. Corrige sus cargos en **Organización → Asignaciones**.

## Corregir una ficha y recuperar un borrador

1. Pulsa **Editar** en la fila. Verifica el registro y cambia los campos disponibles. Al cambiar el tipo de activo, revisa el código propuesto.
2. Si necesitas interrumpir la edición de un activo, espera el aviso **Borrador personal guardado**. Al volver a **Editar**, pulsa **Restaurar borrador** o **Descartar borrador**. Si otra persona actualizó la ficha, revisa la versión actual antes de repetir la corrección.
3. Para publicar la corrección pulsa **Guardar cambios**. Vuelve a abrir la ficha. En activos, procesos y servicios, consulta **Historial** para comprobar la actuación.
4. Para sustituir un cargo, usa **Cambiar propietario (cargo)**, **Cambiar custodio (cargo)** o **Cambiar responsable (cargo)** según la ficha. Elige **Nuevo cargo** y pulsa **Confirmar reasignación**. Para retirar al custodio de un proceso, selecciona **Sin asignar** y confirma. El cambio queda aplicado aunque después canceles la edición de los demás datos.

Desde la [matriz RACI](02-organizacion.md#distribuir-responsabilidades-y-resolver-vacantes) puedes cambiar ambos cargos a la vez, elegir varios consultados (C) e informados (I) o informar a todos los demás cargos con excepciones. Si el nuevo propietario o custodio ya figura en la lista específica de informados, retíralo de I y cambia su responsabilidad en la misma edición de la matriz.

## Cambiar el propietario de varios activos

1. Filtra primero el listado de **Activos**. Cambiar la búsqueda o la empresa borra la selección.
2. Marca hasta 100 activos editables, selecciona el nuevo cargo propietario y pulsa **Previsualizar lote**. Compara el número, nombre y propietario anterior de cada fila con el nuevo cargo. Si el nuevo propietario es custodio de algún activo, revisa la selección antes de aplicar el lote.
3. Pulsa **Confirmar reasignación** dentro de los 15 minutos siguientes. Revisa el resultado por número de activo. Si se omitió alguno, comprueba si cambió la ficha, el permiso o la compatibilidad del cargo. Previsualiza otro lote solo con los pendientes.

## Registrar un proveedor y sus empresas usuarias

![Listado de proveedores con filtro por empresa usuaria y aviso de razón social pendiente](imagenes/inventario-suppliers.png)

*Una misma prestación puede tener responsables, fechas y evaluaciones diferentes en cada empresa usuaria.*

1. En **Terceros → Proveedores**, busca por razón social o marca. Si ya existe, abre la ficha y usa **Editar identidad → Guardar identidad**. La corrección se aplica a todas las empresas que la comparten.
2. Para una ficha nueva, pulsa **Nuevo registro**, completa **Razón social**, **Nombre de fantasía** o ambos. En **Cargos del proveedor** puedes elegir **Propietario (cargo)** y **Custodio (cargo)**. Son opcionales y se pueden modificar o retirar en **Editar identidad**. Estos cargos se reflejan en la matriz RACI y cada servicio o contrato conserva su responsable. Pulsa **Guardar registro**. Revisa las coincidencias por número de ficha. Si se repite el nombre de origen, comprueba el registro inicial.
3. Abre la ficha y pulsa **Registrar servicio**. Describe el **Servicio provisto**, revisa las **Empresas usuarias** y elige **Responsable (cargo)**. Con grupo se marcan todas las empresas que puedes gestionar. Desmarca las que no usen el servicio. Sin grupo, elige las usuarias si hay varias disponibles. Indica la contratante si la conoces, aunque sea otra sociedad. Completa fechas, criticidad y evaluación disponibles y pulsa **Guardar servicio**.
4. Comprueba una relación por usuaria. En **Editar o cerrar** puedes ajustar una sola relación. Para cerrarla, indica en **Término** el último día de uso y guarda. Evita superponer períodos del mismo servicio, proveedor y usuaria.
5. Para reevaluar, abre **Reevaluación del servicio** en la relación correspondiente. Registra criterios, resultado, próxima revisión y respaldo vigente. Pulsa **Guardar reevaluación** y comprueba el calendario de esa empresa.

## Vincular un contrato y sus evidencias

Registrar el uso de un servicio deja pendiente la creación del contrato. El texto de la prestación tampoco crea por sí solo una dependencia.

1. En la ficha del proveedor pulsa **Ver contratos → Nuevo registro**. Verifica empresa y proveedor. Describe el **Servicio contratado**.
2. Para conectarlo al recorrido de impacto, elige **Servicio del inventario (opcional)**. Si falta, pulsa **Abrir servicios vinculados en otra pestaña**. Allí usa **Nuevo registro**, indica empresa, nombre y cargo responsable y pulsa **Guardar registro**. Antes de recargar la pestaña del contrato, anota los datos sin guardar. Reabre el formulario y selecciona el servicio.
3. Completa responsable, criticidad, inicio, término si se conoce y evaluación. Selecciona una evidencia disponible y pulsa **Guardar registro**. También puedes añadirla después con **Vincular evidencia → Confirmar vínculo**. Se conservan los respaldos anteriores.
4. Para cerrar el contrato, usa **Registrar término** o **Anticipar término** y luego **Confirmar término**. La fecha elegida es el último día de vigencia. Después queda en consulta. Comprueba por separado los contratos de las demás filiales.

## Registrar un cliente y una integración

1. En **Terceros → Clientes**, busca al cliente antes de pulsar **Nuevo cliente**. Escribe el **Nombre** obligatorio y completa los datos comerciales y de contacto confirmados. Pulsa **Guardar registro**.
2. Abre la ficha y pulsa **Ver integraciones → Nuevo registro**. Selecciona empresa, cliente y servicio de esa misma sociedad. Si falta el servicio, usa el enlace para abrir los servicios vinculados y regístralo primero.
3. Identifica la **API** y el **Entorno**. Detalla **Datos expuestos**, **Operaciones** y **Permisos**. Por ejemplo, indica que la consulta de pedidos permite leer el número y el estado, sin incluir claves ni datos personales reales.
4. Pulsa **Guardar registro**. Busca por API, cliente o entorno y contrasta la ficha con la exposición prevista. Usa **Quitar filtro** para salir de la consulta de un solo cliente.

![Integraciones identificadas por API, empresa, cliente y entorno](imagenes/inventario-integrations.png)

*Verifica el entorno antes de corregir una integración que también existe en pruebas.*

## Recorrer dependencias y comprobar el impacto

1. Despliega una ficha y pulsa **Explorar dependencias**. En **Impacto y relaciones**, sigue la ruta y selecciona otro registro para continuar desde él.
2. Para añadir una relación, necesitas gestionar ambos extremos. Pulsa **Vincular registro**, elige **Registro relacionado**, explica el **Motivo del vínculo** y pulsa **Guardar vínculo**. Por ejemplo, indica que el portal consulta el listado para mostrar los pedidos pendientes.
3. Comprueba la ruta resultante. Usa **Editar vínculo** para corregir el motivo de una dependencia editable.
4. Abre **Mapa de impacto entre módulos**. Pulsa **Explorar desde aquí** en una coincidencia y usa **Abrir ficha** o **Volver al origen**. Si faltan resultados, revisa las relaciones registradas y tus permisos antes de descartar una afectación.

![Desde el portal de reservas se puede seguir el riesgo de pérdida de datos hasta el control de copias de seguridad y la acción de probar la restauración.](diagramas/impacto.svg)

*En este ejemplo, usa **Explorar desde aquí** en el riesgo para revisar tanto el control como la acción.*

## Guardar y repetir una consulta

1. En activos, procesos, servicios, contratos o integraciones, aplica la búsqueda y el filtro de empresa disponible. Pulsa una cabecera para ordenar y vuelve a pulsarla para invertir el sentido.
2. Despliega **Vistas guardadas**. Comprueba **Orden** y **Mostrar empresa**, escribe el **Nombre de la vista** y pulsa **Guardar vista**.
3. Abre la vista por su nombre y verifica filtros y orden. Para reemplazarlos usa **Editar con filtros actuales → Actualizar vista**. **Eliminar** quita la vista personal y conserva los registros. Si el alcance dejó de estar disponible, elige una empresa autorizada.

## Delegar el inventario

En **Accesos**, el OSI puede duplicar o crear un perfil y elegir los permisos de consulta y edición del tipo que gestiona el responsable. Selecciona la empresa al asignarlo. Para encargar una sola ficha, comprueba que el perfil admita registro y especifica su tipo. Una autorización sobre un activo no incluye un servicio con el mismo número. Revisa por separado la reasignación de custodia y los vínculos.

---

[← Organización y accesos](02-organizacion.md) · [Índice del manual](README.md) · [Controles y aplicabilidad →](04-controles.md)
