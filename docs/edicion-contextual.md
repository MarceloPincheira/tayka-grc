# Cómo corregir datos en Tayka GRC

En **Activos y riesgos → Inventario** y en **Terceros** hay un botón **Editar** junto a cada registro que puedes modificar. Puedes buscar el nombre, abrir el diálogo desde la fila y comprobar los datos antes de guardar. **Nuevo registro** abre el alta de la pestaña actual. Si cancelas, vuelves a la lista.

Los filtros siguen activos. Si el nuevo nombre ya no coincide con tu búsqueda, pulsa **Limpiar filtros** para encontrarlo. Si otra persona modificó la ficha de inventario mientras la tenías abierta, actualiza la página y compara los valores antes de guardar de nuevo.

Si interrumpiste una edición, consulta [cómo recuperar un borrador](manual/03-inventario.md#corregir-una-ficha-y-recuperar-un-borrador) antes de volver a escribir los cambios.

## Qué permite cambiar cada ficha

| Módulo | Acceso y alcance de la edición |
| --- | --- |
| Activos | **Editar** permite corregir el nombre, tipo, sensibilidad y criticidad. **Cambiar propietario** y **Cambiar custodio** abren la confirmación de cargo. |
| Servicios y procesos | Corrige el nombre o cambia el cargo responsable. La empresa y los vínculos se mantienen. |
| Dependencias | Puedes corregir el motivo de un vínculo manual si gestionas ambos extremos. Los vínculos derivados se consultan desde el contrato o la integración. |
| Proveedores | **Editar** permite cambiar la razón social y el nombre de fantasía en la ficha compartida del proveedor. Despliega la ficha para registrar un servicio o elegir **Editar o cerrar** junto a la empresa usuaria. |
| Clientes | **Editar** corrige el nombre compartido. Abre **Ver integraciones** para revisar qué servicio utiliza cada empresa. |
| Contratos | Corrige el servicio descrito, la evaluación y la criticidad mientras esté abierto. Para vincular evidencia o registrar el término, despliega la ficha. Los contratos finalizados conservan su historia. |
| Integraciones | Corrige la API, el entorno, los datos expuestos, las operaciones y los permisos descritos. El cliente y el servicio enlazado se conservan. |
| Empresas, personas y catálogos | Corrige la razón social y el país de una empresa o el nombre y contacto de una persona activa. Las cuentas y los permisos se administran por separado. En las asignaciones puedes añadir o editar un cargo, área o función sin perder lo que estabas completando. |
| Controles y evidencias | En **Implementación → Medidas y pruebas**, puedes corregir el procedimiento antes de la primera prueba con gestión de todas sus aplicaciones visibles y vigentes. Quita los filtros que oculten aplicaciones. **Editar reglas** permite elegir la empresa o un alcance. En **Programaciones**, revisa la pausa o reanudación de la serie. |
| Biblioteca y aplicabilidad | Usa **Nueva versión** o **Nueva evaluación** para conservar los documentos y decisiones anteriores. Los originales y las pruebas que ya se ejecutaron se mantienen. |
| Riesgos, acciones, incidentes y auditorías | Registra desde el listado. En la cabecera de la ficha, **Corregir título** conserva los vínculos. Las acciones completadas, los incidentes cerrados y las auditorías vencidas quedan fuera de esta corrección. En riesgos también puedes cambiar el cargo propietario. |
| Debida diligencia | Corrige el título antes de la revisión. Al asignar una pregunta puedes revisar el área, cargo y plazo. El cuestionario completo y las entregas conservan su espacio de trabajo. |
| Comité | Los asuntos en agenda o postergados permiten **Editar asunto o asignar sesión**. Se conservan las votaciones y las actas firmadas. |
| Indicadores | En **Resumen → Indicadores**, edita el nombre, criterio, objetivo de un OKR o umbral. La empresa se mantiene. Si existe alguna medición, incluso fuera de las fechas consultadas, también se mantienen el tipo y la unidad. |
| Perfil y accesos | El nombre visible se corrige en **Mi perfil**. Usa las solicitudes y decisiones de **Accesos** para cambiar permisos. Las conexiones de IA siguen siendo de consulta. |
| Bandeja, comunicaciones, Excel y bitácora | Abre el registro de origen desde el aviso. Los mensajes enviados, las importaciones aplicadas y la bitácora conservan su contenido. Para trabajar con nuevas filas de Excel, valida la carga antes de aplicarla. |

## Reasignar responsabilidades

En [Organización → Responsabilidades → Reasignar responsabilidades](http://localhost:8080/organizacion?tab=reasignacion) se resuelven dos situaciones.

- **Cargos sin titular.** El registro ya tiene un cargo responsable. Usa **Asignar titular** para indicar quién ocupa ese cargo en la empresa durante el período correspondiente.
- **Responsabilidades por reasignar.** El registro todavía depende de una persona o falta confirmar el cargo. Abre el registro indicado o la matriz RACI para resolverlo.

Si ambas listas están vacías, no hay trabajo de reasignación. Puedes consultar el historial de asignaciones. El buscador admite «vacantes», «sin titular» y «reasignar».

El cambio de cargo se confirma por separado y queda registrado aunque después canceles la edición de otros campos. Asignar una responsabilidad no concede permisos de acceso. Consulta la [guía de continuidad](continuidad-cargos.md).

## Permisos y comprobaciones

La identidad compartida de clientes y proveedores requiere gestión global de inventario. La gestión de una sociedad permite trabajar sobre sus registros y servicios según el permiso vigente. El servidor comprueba la autorización al guardar.

- Los casos de [inventario](../tests/Feature/Workspace/InventoryEditTest.php), [organización](../tests/Feature/Identity/EditDirectoryTest.php) y [expedientes](../tests/Feature/Risk/ContextualTitleTest.php) comprueban las denegaciones, el ámbito y la bitácora de cambios. Cubren riesgos de control de acceso y trazabilidad de OWASP A01 y A09, MITRE ATT&CK T1078 y CIS 6 y 8.
- Las pruebas de [medidas](../tests/Feature/Compliance/ControlMeasuresTest.php) e [indicadores](../tests/Feature/Workspace/WorkspaceTest.php) verifican que editar la definición conserva las aplicaciones y mediciones.
- El [recorrido del inventario](../tests/browser/inventory-editor.spec.ts) comprueba que se puede editar sin desplegar las fichas, cancelar, conservar filtros y volver a consultar los datos. La revisión se realiza con datos sintéticos. Queda pendiente que cada organización valide quién puede administrar las identidades compartidas y qué cargos requieren suplencia.
