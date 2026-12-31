# Continuidad de las responsabilidades

El registro conserva el cargo y la empresa del recurso. Si cambia el titular del cargo de OSI en una filial, los activos y controles de esa filial siguen bajo responsabilidad del OSI. Las firmas, revisiones, votos y actuaciones en bitácora conservan la identidad de la persona que intervino.

## Definir las funciones de un cargo

En [Organización → Áreas y cargos → Cargos](http://localhost:8080/organizacion?tab=catalogos&catalog=positions) abre **Nuevo cargo** o **Editar**. Escribe el nombre y, si quieres, resume el objetivo del puesto en **Descripción breve**. Pega en **Funciones del cargo** las responsabilidades que definió Recursos Humanos. Puedes guardar hasta 12 000 caracteres de texto libre con sus párrafos, viñetas y saltos de línea. Pulsa **Guardar**. Puedes buscar el cargo por una frase del texto.

Si también quieres vincular una actividad para asignarla a un titular, despliega **Actividades del SGSI**. Selecciona una o varias de las disponibles o usa **Nueva función** para crear una actividad y dejarla marcada. Una función recién guardada queda disponible para otros cargos, incluso si cancelas el borrador del cargo. El texto de Recursos Humanos se conserva por separado.

Al guardar el cargo se actualiza la selección. Quitar una función conserva la actividad y las asignaciones existentes. Las actividades que aparecen bajo **Solo en asignaciones** proceden del historial y puedes incluirlas al editar el cargo. En **Funciones disponibles** puedes buscar o corregir cualquier función. El nombre y la descripción se comparten entre los cargos y asignaciones que la utilizan.

## Asignar o sustituir a un titular

1. En **Organización → Áreas y cargos** registra las áreas y los cargos que falten. Un mismo cargo puede utilizarse en varias empresas.
2. En **Organización → Asignaciones → Asignar titular** elige empresa, área, cargo, función, persona y vigencia. Para un relevo selecciona la sustitución desde el historial y confirma la fecha de inicio en UTC. El inicio cuenta y el instante de término queda fuera de la asignación.
3. Revisa **Organización → Responsabilidades → Reasignar responsabilidades**. El oficial puede ver los cargos en uso sin titular vigente, agrupados por empresa. Para la RACI de clientes y proveedores se comprueba el ámbito corporativo. La misma vista identifica responsabilidades anteriores que requieren revisión.
4. Revisa los permisos de ambas cuentas. La asignación mantiene las responsabilidades institucionales y las concesiones de acceso se controlan por separado. Si el cargo tiene varios titulares, comprueba que todos deban recibir los pendientes.

```mermaid
flowchart TD
    accTitle: Qué cambia al relevar a un titular
    accDescr: Las actuaciones pasadas conservan a su autor. Desde el inicio del relevo el nuevo titular asume las tareas del cargo. Los permisos de cada cuenta se revisan por separado.
    A["Relevo del titular"] --> B["Historial"]
    A --> C["Pendientes"]
    B --> D["Se conserva<br/>la autoría"]
    C --> E["Pasan al<br/>nuevo titular"]
    D --> F["Revisar los permisos<br/>de ambas cuentas"]
    E --> F
```

## Leer y modificar la matriz RACI

En [Organización → Responsabilidades → Matriz RACI](http://localhost:8080/organizacion?tab=raci), cada fila identifica la actividad y su elemento de inventario. Los activos muestran también la empresa. Las columnas corresponden a los cargos que participan en las filas visibles. Una celda puede reunir varias letras.

| Actividad | OSI | CTO | CFO | CEO |
| --- | :---: | :---: | :---: | :---: |
| Verificar los permisos de aprobación | A | R | C | I |
| Evaluar los accesos de soporte | R | C | A | I |

**R** ejecuta la actividad, **A** responde por el resultado, **C** recibe la consulta e **I** recibe la información. El guion indica que ese cargo no interviene. «Cargo pendiente» indica que falta confirmar un cargo para un rol de la actividad.

- En una fila de **Inventario**, **Cambiar responsables** actualiza la ficha de origen. Las actividades manuales conservan su reparto.
- Usa **Nueva actividad** para registrar una tarea específica. En una fila manual, **Cambiar responsables** modifica esa actividad.
- En **I · Se informa**, elige **Todos los demás cargos** si también quieres incluir cargos futuros. Puedes retirarlos de la distribución en **Excepto estos cargos**. Para mantener una lista cerrada, selecciona los cargos concretos. Los cargos con R, A o C quedan fuera de I. Guardar la matriz no envía avisos.

Consulta el [procedimiento de asignación y revisión de vacantes](manual/02-organizacion.md#distribuir-responsabilidades-y-resolver-vacantes). **Incluir historial** muestra los periodos en UTC y las versiones anteriores de solo lectura. Los nombres de registros personales antiguos se conservan en el historial sin inferir cargos. En pantallas estrechas desplaza la tabla con el dedo o usa las flechas del teclado cuando tenga el foco.

## Qué se asigna

| Área | Regla |
| --- | --- |
| Inventario | El activo tiene cargo propietario y cargo custodio. Servicios, procesos y contratos tienen cargo responsable. |
| Controles | La SoA, las evaluaciones y la matriz legal seleccionan cargos. Se permite registrar una vacante con una advertencia. |
| Evidencias | Se requiere al menos un titular con cuenta habilitada en cada empresa al iniciar o reanudar una serie. El acceso derivado del cargo se comprueba en cada operación. El proceso `cumplimiento:procesar` avisa a los nuevos titulares de las solicitudes pendientes. Revisa y reanuda las series pausadas. |
| Riesgos y acciones | El propietario y el responsable se identifican por cargo. Las evaluaciones y avances conservan el autor. |
| Terceros | La asignación de preguntas comprueba empresa, área, cargo y permisos. Los compromisos y la biblioteca conservan el cargo. |
| RACI | Las funciones de ejecutar, responder por el resultado, consultar e informar se asignan por cargo. Al modificar el reparto queda una versión anterior. |
| Excel | Se utiliza el nombre de catálogo, según las [reglas de intercambio](intercambio.md). |

## Transición

Las claves anteriores de persona y cuenta se conservan separadas. Un mismo número en dos catálogos no indica relación. El oficial debe confirmar los registros pendientes en el módulo de origen. Para una decisión anterior vigente, incluso si se excluyó el control, puede completar el cargo desde Aplicabilidad. Una solicitud de evidencia anterior sin cargo conserva el destinatario original hasta que un gestor le asigne un cargo. Esta acción se audita. Los hechos históricos y los documentos aprobados se conservan.

Las plantillas con identificadores de usuario quedan archivadas. Deben crearse nuevas plantillas con columnas de cargo. Consulta las restricciones de reversión en la guía de intercambio. Si se requiere volver a una versión previa, las migraciones bloquean la eliminación de referencias a cargos ya utilizadas.

## Evidencia de control

Esta revisión local complementa la [matriz de seguridad](auditoria/seguridad.md).

| Riesgo y referencias | Prueba y límite |
| --- | --- |
| Cambios de funciones sin permiso o pérdida de historial. OWASP A01, MITRE ATT&CK T1078 y CIS 6 | [Funciones de cada cargo](../tests/Feature/Identity/PositionFunctionsTest.php) comprueba autorización, vínculos duplicados, revisión concurrente, bitácora y conservación de asignaciones. [Recorrido de Cargos](../tests/browser/organization-catalogs.spec.ts) cubre el alta y la reutilización. Cada organización debe revisar qué actividades históricas incorpora al perfil de cada cargo. |
| Acceso residual o de otra filial. OWASP A01, MITRE ATT&CK T1078 y CIS 6 | [Continuidad](../tests/Feature/Identity/ContinuityTest.php), [inventario](../tests/Feature/Workspace/InventoryAccessTest.php), [cumplimiento](../tests/Feature/Compliance) y [avisos](../tests/Feature/Support/NoticeVisibilityTest.php) comprueban vigencia, aislamiento y acceso tras el relevo. Revisar las concesiones personales independientes. |
| Cambio indebido de titular. MITRE ATT&CK T1098, OWASP A01 y A09, CIS 6 y 8 | Las pruebas de identidad y de cumplimiento verifican denegaciones y bitácora. Revisar asignaciones múltiples y pendientes corporativos antes de la puesta en servicio. |
| Sustitución de identificadores. OWASP A08 y CIS 16 | [Intercambio](../tests/Feature/Exchange/ExchangeTest.php) y [RACI](../tests/Feature/Identity/OrganizationTest.php) comprueban contratos y validaciones. Revisar plantillas externas antes de reutilizarlas. |

La [lógica de la matriz](../tests/frontend/raci.test.ts) y el [recorrido en navegador](../tests/browser/workspace.spec.ts) comprueban roles combinados, búsqueda e historial. Para OWASP A01 y A08, MITRE ATT&CK T1565 y CIS 6 y 16, la [prueba de continuidad](../tests/Feature/Identity/ContinuityTest.php) verifica el rechazo de un actor sin permiso, de cargos inexistentes y de identificadores de persona en lugar de cargos. La vista usa los datos autorizados de Organización y mantiene la escritura y la bitácora existentes.

Quedan fuera de estas pruebas locales el directorio corporativo, la entrega externa de alertas y la revisión organizativa de los titulares reales.
