# Alcance del SGSI y servicios de proveedores

Cada instalación gestiona un SGSI. La declaración de alcance identifica qué servicios y sociedades abarca. Para comprobar qué incluye una certificación, consulta la versión de la declaración que se usó al emitirla.

Para [registrar una empresa o configurar el grupo](manual/02-organizacion.md#registrar-sociedades-y-configurar-el-grupo), abre **Organización → Empresas**. El [recorrido de incorporación y evaluación](incorporacion-y-evaluacion-sgsi.md) muestra cómo se utiliza este perímetro en Controles, Biblioteca y Riesgos.

| Registro | Qué determina |
| --- | --- |
| Nombre del grupo | La identidad corporativa que se muestra en la cobertura de controles cuando se configura el grupo. |
| Empresas del grupo | Las sociedades del directorio, identificadas por razón social y país. |
| Declaración de alcance | El nombre del grupo, el texto del alcance y las sociedades incluidas en cada versión. |
| Certificado vigente | La última emisión externa registrada y dentro de sus fechas de validez. La lista de sociedades corresponde a la versión certificada. |
| Alcance de servicio | Los procesos, partes interesadas, necesidades, período y sociedades donde se realiza el seguimiento operativo. |
| Servicio de un proveedor | Qué sociedad lo utiliza, cuál lo contrata si se conoce y quién se responsabiliza de cada uso. |
| Ficha personal | La sociedad contratante opcional. Las asignaciones, la cuenta y los permisos tienen su propia vigencia. |

## Elegir cómo trabajar con las empresas del SGSI

En [Organización → Empresas](http://localhost:8080/organizacion?tab=empresas), registra las razones sociales que correspondan. Si administras la organización, pulsa **Configurar SGSI** y escribe el nombre del grupo. Si hay una sola empresa, puedes usar su nombre.

- Elige **Sí, trabajar como grupo** cuando todas las empresas del grupo o consorcio compartan el SGSI. En **¿Qué empresa administrará los nuevos documentos del grupo?** elige la empresa cuyos permisos y reglas de revisión se aplicarán a los documentos nuevos. Si hay una sola, se propone automáticamente. La Biblioteca mostrará el nombre del grupo en las versiones nuevas.
- Elige **No, trabajar por empresa** para seleccionar la empresa en cada alta documental y poder filtrar por ella. Es la opción inicial de las instalaciones anteriores.

Pulsa **Guardar configuración**. En modo común, el panel, los indicadores, Controles, Evidencias, el inventario, la búsqueda y los listados de riesgos, incidentes, acciones y auditorías muestran el grupo con los datos a los que tienes acceso. Si entras por un enlace a una sola empresa, limpia el filtro para volver al conjunto. Las fichas de empleo, permisos, contratos y pruebas mantienen la sociedad correspondiente.

En Empresas puedes consultar quién administra los documentos nuevos. Para definir qué sociedades integran el SGSI, abre **Gestionar la declaración de alcance del grupo**. Este enlace se muestra a quienes pueden gestionar controles de todo el grupo. Allí se distinguen las sociedades declaradas y las que cubre el certificado vigente.

Cambiar de modo conserva la empresa de los documentos existentes y el alcance de certificación. Puedes modificar el nombre del grupo o elegir otra empresa para las altas futuras. La [guía de Biblioteca](gestion-documental.md) explica cómo se conserva la identidad de las versiones.

**Controles → Estado de controles** muestra el nombre actual. Si está sin definir, utiliza el de la última declaración que puedas consultar. Sin una declaración visible, muestra el nombre de la única empresa si la cobertura es individual o **Grupo** si abarca varias sociedades. La bitácora registra el cambio de nombre y las declaraciones y certificaciones anteriores quedan intactas.

## Primera declaración

1. Comprueba que el directorio incluya al menos una sociedad.
2. Con permiso corporativo de gestión de controles, abre [Controles → Alcance del grupo](http://localhost:8080/controles?tab=grupo). Pulsa **Crear declaración**. Revisa el nombre sugerido o escríbelo si el campo está vacío. Describe el alcance del SGSI, comprueba las sociedades seleccionadas y guarda la declaración.
3. Presenta la solicitud por el canal acordado con la certificadora. **Registrar solicitud de certificación** deja constancia en Tayka GRC. El envío es externo.
4. Una vez emitido, utiliza **Registrar certificado** e indica referencia, organismo certificador, fecha de emisión y último día de vigencia. La referencia y las fechas deben corresponder al documento recibido.

## Ampliar la certificación

Si un grupo incluye dos sociedades y aparece una tercera, registra primero su razón social. La declaración mostrará que todavía falta incluirla. En **Nueva versión**, revisa el nombre sugerido, el texto y las sociedades anteriores, marca la tercera y guarda. El nombre sugerido es el corporativo actual o, si falta, el de la versión anterior. Vuelve a tramitar la solicitud.

Durante la ampliación se muestran tres sociedades declaradas y dos cubiertas por el certificado, si sigue vigente. La cobertura cambia cuando el gestor registra la nueva emisión. Si el certificado vence antes, la pantalla indica que no hay certificado vigente. Un certificado anterior sustituido permanece en el historial. Cada versión preserva los nombres y países al guardar.

## Declaración de aplicabilidad y seguimiento

En **Marcos y alcances → Crear alcance**, el modo común propone el grupo cuando la última declaración incluye a todas las empresas. Si falta alguna, revisa **Alcance del grupo** antes de registrar el servicio para todas. En el modo por empresa también puedes elegir una sociedad concreta. En **Aplicabilidad → Registrar aplicabilidad** selecciona el servicio, la edición del control, el cargo, la justificación y la fecha de revisión. La opción corporativa registra la decisión una sola vez y genera las celdas de seguimiento por sociedad. Cada sociedad mantiene sus evaluaciones, obligaciones, permisos y evidencias.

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

1. Abre la ficha y pulsa **Registrar servicio**. Escribe el servicio provisto y selecciona una o varias **Empresas usuarias**. Puedes usar **Seleccionar todas** para incluir las sociedades que administras.
2. Selecciona el **Responsable (cargo)**. Indica la **Empresa contratante** si se conoce. Puede ser una sociedad distinta de las usuarias. Completa las fechas disponibles, la criticidad y la evaluación por separado. Puedes dejar pendiente la evaluación.
3. Pulsa **Guardar servicio**. Se guarda una relación por usuaria, con los datos iniciales compartidos. En **Editar o cerrar** puedes cambiar los de una sociedad sin alterar las otras.
4. Para cerrar una relación, indica en **Término** el último día de uso. A partir del día siguiente queda en el historial como **Finalizado** y ya no admite edición. Si la prestación se reanuda, registra otro período.

Por ejemplo, si una matriz contrata soporte para dos filiales, selecciona solo las dos filiales como usuarias y la matriz como contratante. El resumen indicará un servicio y dos empresas. Si falta la evaluación de una filial, habrá una relación sin evaluar.

Las fechas incluyen ambos extremos. Una fecha de inicio desconocida deja la vigencia **Por confirmar**. Un período sin inicio o término limita la posibilidad de registrar otro uso porque el extremo desconocido queda abierto. El sistema rechaza el alta completa si se repite una usuaria, se invierten las fechas o se superponen períodos del mismo servicio, proveedor y usuaria.

### Consultar el alcance y los permisos

- **Filtrar por empresa usuaria** acota la búsqueda de servicios, el detalle, los contadores y el historial a esa sociedad. El resumen cuenta nombres de servicio y usuarias distintos, incluidos los usos programados y por confirmar. Los finalizados quedan fuera del recuento.
- La consulta depende del permiso de inventario de la usuaria. Administrar únicamente a la contratante no da acceso a las demás sociedades. Si la contratante aparece como **Acceso restringido**, su identidad se conserva al editar otros datos. **Sin informar** indica que falta registrarla.
- Para guardar debes tener acceso a la ficha y permiso de gestión sobre todas las usuarias seleccionadas y la contratante que quieras asignar. Una selección fuera de alcance se rechaza en su totalidad. Si otra persona actualizó la ficha, recarga y revisa los cambios antes de guardar.
- Puedes registrar el uso antes de contar con un contrato. **Ver contratos** abre los contratos del proveedor que puedes consultar. El registro de uso por sí solo no crea un contrato, adjunta evidencias ni genera dependencias automáticas. Gestiona los respaldos en [Terceros → Contratos](http://localhost:8080/inventario?tab=contracts) y comprueba los vínculos con servicios y procesos en el inventario.

## Personas y cargos

En **Organización → Personas y cuentas**, elige la razón social contratante si corresponde. Una persona contratada por una sociedad puede ejercer un cargo en varias, mediante asignaciones expresas. Un traslado conserva los cargos y exige revisar los permisos. La [guía de continuidad](continuidad-cargos.md) explica los relevos y las vacantes.

## Comprobaciones

El servidor restringe el historial y la gestión de declaraciones a quienes administran los controles del grupo. Rechaza solicitudes repetidas, versiones obsoletas y cambios parciales de perímetro. La bitácora conserva la identidad del actor. Estas comprobaciones cubren autorización e integridad en la [matriz local de seguridad](auditoria/seguridad.md), en particular OWASP A01, A08 y A09, MITRE ATT&CK T1078 y CIS 6, 8 y 16.

Las [pruebas de versión y certificación](../tests/Feature/Compliance/GroupDeclarationTest.php), [alcance por servicio](../tests/Feature/Compliance/GroupServiceTest.php) y [recorrido del grupo](../tests/browser/group-declarations.spec.ts) usan datos aislados. La validación de la autenticidad del certificado y la gestión ante la entidad certificadora siguen a cargo del grupo.

Las pruebas de [identidad y permisos por sociedad](../tests/Feature/Workspace/CorporateServicesTest.php), [filtros y cierre de servicios](../tests/browser/servicios-proveedores.spec.ts) y [exportación de contratos](../tests/Feature/Exchange/ExchangeTest.php) cubren la gestión de proveedores.
