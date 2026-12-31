# Alcance del SGSI y servicios de proveedores

En Tayka GRC hay una organización y un SGSI por instalación. La organización puede tener un único grupo empresarial o trabajar directamente con sus empresas. Cada razón social se registra una vez. El grupo se configura aparte y abarca todo el directorio.

Para [registrar una empresa o configurar el grupo](manual/02-organizacion.md#registrar-sociedades-y-configurar-el-grupo), abre **Organización → Empresas**. El [recorrido de incorporación y evaluación](incorporacion-y-evaluacion-sgsi.md) muestra cómo se utiliza este perímetro en Controles, Biblioteca y Riesgos.

| Registro | Qué determina |
| --- | --- |
| Nombre del grupo | La identidad corporativa que se muestra en la cobertura de controles cuando se configura el grupo. |
| Empresas | Las sociedades del directorio, identificadas por razón social y país. |
| Declaración de alcance | El nombre del grupo, el texto del alcance y las sociedades incluidas en cada versión. |
| Certificado vigente | La última emisión externa registrada y dentro de sus fechas de validez. La lista de sociedades corresponde a la versión certificada. |
| Alcance de servicio | Los procesos, partes interesadas, necesidades, período y sociedades donde se realiza el seguimiento operativo. |
| Servicio de un proveedor | Qué sociedad lo utiliza, cuál lo contrata si se conoce y quién se responsabiliza de cada uso. |
| Ficha personal | La sociedad contratante opcional. Las asignaciones, la cuenta y los permisos tienen su propia vigencia. |

## Elegir cómo trabajar con las empresas del SGSI

En [Organización → Empresas](http://localhost:8080/organizacion?tab=empresas), registra las razones sociales que correspondan. Si existe un grupo, pulsa **Configurar SGSI**, activa **Usar un grupo empresarial** y escribe su nombre una sola vez. El directorio reserva ese nombre y su variante con el prefijo «Grupo». Si trabajas sin grupo, deja desmarcada la opción y elige la empresa en cada alta documental.

- Elige **Una empresa custodia los documentos del grupo** para centralizar el registro. En **¿Qué empresa administrará los nuevos documentos del grupo?** elige la empresa cuyos permisos y reglas de revisión se aplicarán a los documentos nuevos. Si hay una sola, se propone automáticamente. La Biblioteca mostrará el nombre del grupo en las versiones nuevas.
- Elige **Elegir la empresa en cada documento** para asignar la custodia en cada alta. Esta opción conserva el grupo empresarial y sus sociedades.

Pulsa **Guardar configuración**. Con grupo, el panel, los indicadores, Controles, Evidencias, el inventario, la búsqueda y los listados de riesgos, incidentes, acciones y auditorías muestran el grupo con los datos a los que tienes acceso. Esto también se aplica al elegir una empresa por documento. Sin grupo, las consultas generales ofrecen filtros de empresa cuando corresponda. Si entras por un enlace a una sola empresa, limpia el filtro para volver al conjunto. Las fichas de empleo, permisos, contratos y pruebas mantienen la sociedad correspondiente.

En Empresas puedes consultar quién administra los documentos nuevos. Para definir qué sociedades integran el SGSI, abre **Gestionar la declaración de alcance del grupo**. Este enlace se muestra a quienes pueden gestionar controles de todo el grupo. Allí se distinguen las sociedades declaradas y las que cubre el certificado vigente.

Cambiar de modo conserva la empresa de los documentos existentes y el alcance de certificación. Puedes modificar el nombre del grupo o elegir otra empresa para las altas futuras. La [guía de Biblioteca](gestion-documental.md) explica cómo se conserva la identidad de las versiones.

**Controles → Estado de controles** muestra el nombre actual. Sin grupo muestra el nombre de la empresa si es única o **Empresas** cuando son varias. Las declaraciones anteriores se consultan en **Historial de alcance**. La bitácora registra el cambio de nombre y las declaraciones y certificaciones anteriores quedan intactas.

## Primera declaración

1. Comprueba que el directorio incluya al menos una sociedad.
2. Con permiso corporativo de gestión de controles, abre [Controles → Alcance del grupo](http://localhost:8080/controles?tab=grupo). Pulsa **Crear declaración**. El nombre lo determina la configuración de Organización. Describe el alcance del SGSI, comprueba las sociedades seleccionadas y guarda la declaración.
3. Presenta la solicitud por el canal acordado con la certificadora. **Registrar solicitud de certificación** deja constancia en Tayka GRC. El envío es externo.
4. Una vez emitido, utiliza **Registrar certificado** e indica referencia, organismo certificador, fecha de emisión y último día de vigencia. La referencia y las fechas deben corresponder al documento recibido.

## Ampliar la certificación

Si un grupo incluye dos sociedades y aparece una tercera, registra primero su razón social. La declaración mostrará que todavía falta incluirla. En **Nueva versión**, revisa el texto y las sociedades anteriores, marca la tercera y guarda. Si cambia la denominación corporativa, publica una nueva versión con el nombre actualizado. Vuelve a tramitar la solicitud.

Durante la ampliación se muestran tres sociedades declaradas y dos cubiertas por el certificado, si sigue vigente. La cobertura cambia cuando el gestor registra la nueva emisión. Si el certificado vence antes, la pantalla indica que no hay certificado vigente. Un certificado anterior sustituido permanece en el historial. Cada versión preserva los nombres y países al guardar.

## Declaración de aplicabilidad y seguimiento

En **Marcos y alcances → Crear alcance**, elige **Todas las empresas declaradas** o **Una empresa**. La selección colectiva requiere una declaración del grupo activo. El selector individual ofrece únicamente empresas. Si faltan sociedades para el servicio compartido, actualiza **Alcance del grupo**. En **Aplicabilidad → Registrar aplicabilidad** selecciona el servicio, la edición del control, el cargo, la justificación y la fecha de revisión. La opción corporativa registra la decisión una sola vez y genera las celdas de seguimiento por sociedad. Cada sociedad mantiene sus evaluaciones, obligaciones, permisos y evidencias.

Una nueva versión del grupo conserva los alcances de servicio anteriores y sus decisiones. Para un servicio ya registrado, incorpora la nueva sociedad creando el alcance local de ese servicio y período y registrando la aplicabilidad correspondiente. Las evaluaciones y evidencias de las demás sociedades no se copian.

## Proveedores y servicios compartidos

### Identificar al proveedor

1. En [Terceros → Proveedores](http://localhost:8080/inventario?tab=suppliers), busca por razón social, nombre de fantasía, nombre de origen o número de ficha. Comprueba las coincidencias antes de crear una ficha. Dos proveedores pueden compartir una marca y corregir un nombre no fusiona registros.
2. Si ya existe, abre la ficha y pulsa **Editar identidad**. En registros antiguos, Tayka GRC conserva el nombre de origen y deja pendiente su clasificación. Completa solo los datos confirmados y pulsa **Guardar identidad**. Los contratos siguen vinculados a la misma ficha.
3. Para dar de alta un proveedor, pulsa **Nuevo registro**, completa **Razón social**, **Nombre de fantasía** o ambos y selecciona **Guardar registro**. Hace falta gestión global del inventario para crear o editar esta identidad compartida.

Al crear o editar, si la razón social coincide con la de otras fichas visibles, se muestran los números de esas fichas para que las revises. La comparación ignora mayúsculas y espacios sobrantes. Compartir solo el nombre de fantasía no genera ese aviso.

El aviso permite guardar homónimos y mantiene cada ficha por separado. Al dar de alta un proveedor sigue siendo obligatorio que el **nombre de origen** sea único. Se toma de la razón social inicial o, si falta, del nombre de fantasía. Si ese valor ya existe, revisa la ficha original antes de repetir el alta. Editar la identidad conserva el nombre de origen.

La matriz RACI muestra los nombres actuales disponibles. El Excel de contratos conserva el nombre de origen en **Proveedor** y añade **Razón social** y **Nombre de fantasía**. La descarga requiere permisos vigentes de intercambio e inventario para la sociedad elegida.

### Registrar y cerrar servicios

1. Abre la ficha y pulsa **Registrar servicio**. Escribe el servicio provisto y selecciona una o varias **Empresas usuarias**. Con grupo se marcan todas las empresas que puedes gestionar. Desmarca las excepciones. Sin grupo, si hay varias, elige las usuarias o marca **Todas las empresas**. Si solo puedes gestionar una, se propone automáticamente.
2. Selecciona el **Responsable (cargo)**. Indica la **Empresa contratante** si se conoce. Puede ser una sociedad distinta de las usuarias. Completa las fechas disponibles, la criticidad y la evaluación por separado. Puedes dejar pendiente la evaluación.
3. Pulsa **Guardar servicio**. Se guarda una relación por usuaria, con los datos iniciales compartidos. En **Editar o cerrar** puedes cambiar los de una sociedad sin alterar las otras.
4. Para cerrar una relación, indica en **Término** el último día de uso. A partir del día siguiente queda en el historial como **Finalizado** y ya no admite edición. Si la prestación se reanuda, registra otro período.

Si una empresa contrata soporte para otras dos, marca a las dos que lo usan e indica la empresa que contrata. El resumen mostrará un servicio y dos empresas usuarias. Si falta la evaluación de una, aparecerá una relación sin evaluar.

Las fechas incluyen ambos extremos. Una fecha de inicio desconocida deja la vigencia **Por confirmar**. Un período sin inicio o término limita la posibilidad de registrar otro uso porque el extremo desconocido queda abierto. El sistema rechaza el alta completa si se repite una usuaria, se invierten las fechas o se superponen períodos del mismo servicio, proveedor y usuaria.

### Consultar el alcance y los permisos

- Sin grupo o al abrir un enlace acotado, **Filtrar por empresa usuaria** limita la búsqueda de servicios, el detalle, los contadores y el historial a esa sociedad. El resumen cuenta nombres de servicio y usuarias distintos, incluidos los usos programados y por confirmar. Los finalizados quedan fuera del recuento.
- La consulta depende del permiso de inventario de la usuaria. Administrar únicamente a la contratante no da acceso a las demás sociedades. Si la contratante aparece como **Acceso restringido**, su identidad se conserva al editar otros datos. **Sin informar** indica que falta registrarla.
- Para guardar debes tener acceso a la ficha y permiso de gestión sobre todas las usuarias seleccionadas y la contratante que quieras asignar. Una selección fuera de alcance se rechaza en su totalidad. Si otra persona actualizó la ficha, recarga y revisa los cambios antes de guardar.
- Puedes registrar el uso antes de contar con un contrato. **Ver contratos** abre los contratos del proveedor que puedes consultar. El registro de uso por sí solo no crea un contrato, adjunta evidencias ni genera dependencias automáticas. Gestiona los respaldos en [Terceros → Contratos](http://localhost:8080/inventario?tab=contracts) y comprueba los vínculos con servicios y procesos en el inventario.

## Personas y cargos

En **Organización → Personas y cuentas**, elige la razón social contratante si corresponde. Una persona contratada por una sociedad puede ejercer un cargo en varias, mediante asignaciones expresas. Un traslado conserva los cargos y exige revisar los permisos. La [guía de continuidad](continuidad-cargos.md) explica los relevos y las vacantes.

## Comprobaciones

El servidor restringe el historial y la gestión de declaraciones a quienes administran los controles del grupo. Rechaza solicitudes repetidas, versiones obsoletas y cambios parciales de perímetro. La bitácora conserva la identidad del actor. Estas comprobaciones cubren autorización e integridad en la [matriz local de seguridad](auditoria/seguridad.md), en particular OWASP A01, A08 y A09, MITRE ATT&CK T1078 y CIS 6, 8 y 16.

Las [pruebas de versión y certificación](../tests/Feature/Compliance/GroupDeclarationTest.php), [alcance por servicio](../tests/Feature/Compliance/GroupServiceTest.php) y [recorrido del grupo](../tests/browser/group-declarations.spec.ts) usan datos aislados. La validación de la autenticidad del certificado y la gestión ante la entidad certificadora siguen a cargo del grupo.

Las pruebas de [identidad y permisos por sociedad](../tests/Feature/Workspace/CorporateServicesTest.php), [filtros y cierre de servicios](../tests/browser/servicios-proveedores.spec.ts) y [exportación de contratos](../tests/Feature/Exchange/ExchangeTest.php) cubren la gestión de proveedores.

## Rectificar un custodio duplicado en instalaciones anteriores

La migración de esquema conserva las fichas existentes. Si una ficha reproduce el nombre del grupo, comprueba su origen antes de actuar. Una razón social parecida puede ser legítima. El operador de mantenimiento debe conservar un respaldo restaurable y verificar los identificadores de origen, destino y revisión con quien administra la organización.

La consola local permite una simulación sin escrituras.

```sh
php artisan tayka:rectificar-custodia --empresa-duplicada="$ORIGEN" --custodia="$DESTINO" --revision="$REVISION"
```

Solo después de revisar la simulación y confirmar el destino, añade `--aplicar`. La operación exige una única coincidencia con la identidad corporativa, la custodia vigente en esa ficha y ninguna referencia empresarial adicional. Si falla una comprobación, conserva los registros y requiere revisión. La [acción de rectificación](../app/Identity/Actions/RectifyGroupCustody.php) archiva la ficha completa en `group_company_archives`, actualiza el custodio e incrementa la revisión dentro de una transacción. La empresa elegida custodiará los documentos nuevos. Verifica la bitácora con `php artisan tayka:verificar-eventos` y revisa el directorio y la matriz legal.
