# Verificación de la matriz de inventario

## Ciclos TDD observados

- Antes de incorporar las filas automáticas fallaron tres pruebas de Pest por cargos ausentes, tres de Vitest por filas omitidas y los recorridos de escritorio que buscaban el inventario en la matriz. Se reprodujo también la falta de cargos propios en el alta y la edición del proveedor. La consulta final muestra una fila por ficha, incluso sin asignaciones, y mantiene independientes los servicios y contratos.
- Las pruebas de separación reprodujeron la aceptación de R y A en un mismo cargo, incluso en actividades manuales y datos de ejemplo. Se comprobó el rechazo en altas, cambios individuales, lotes, importación y reversión, además del intercambio válido de los dos cargos y la señalización de conflictos anteriores.
- Las ocho pruebas de edición desde RACI fallaron inicialmente con HTTP 404. Pasaron con 172 aserciones al incorporar la operación. En Vitest fallaron siete casos por los procesos, el filtro de conflictos y los valores iniciales del formulario. Pasaron los 18 casos del grupo tras el cambio. Playwright reprodujo la ausencia de «Cambiar responsables» en filas automáticas de activos y proveedores.
- La comprobación de eventos detectó que se ocultaba el identificador de custodia al modificar activos y procesos. Tras ajustar el tratamiento de este campo para las tres clases de ficha, pasaron las 79 pruebas del grupo con 1238 aserciones.
- Se reprodujeron la edición de actividades sobre versiones sustituidas, la creación de historial sin cambios y la falta de «Sin asignar» al editar una custodia de proceso en Inventario. Se verificó el rechazo de versiones antiguas, la cancelación sin escritura y la retirada explícita de custodias opcionales.

## Regresión

Las pruebas se ejecutaron en contenedores con datos sintéticos y bases aisladas. Los conjuntos se solapan y sus recuentos no se suman.

- Pest completó 989 pruebas y 27 402 aserciones antes de los últimos ajustes de concurrencia y custodia opcional. La repetición final de los grupos afectados completó 444 pruebas y 10 441 aserciones.
- Vitest completó 424 pruebas en 69 archivos. Pasaron Larastan, Pint sobre los archivos PHP modificados, la comprobación de tipos y la compilación. Vite avisó del tamaño de algunos paquetes.
- Pasaron 44 recorridos de Playwright y, tras los últimos ajustes, se repitieron los 16 de workspace, process-raci y servicios-proveedores en escritorio y móvil. Se contrastaron matriz y ficha en ambos sentidos, filtros, persistencia, acceso por teclado y los controles de accesibilidad de workspace. Se corrigió el desbordamiento observado inicialmente a 390 píxeles de ancho.
- Se regeneró el manual y se comprobaron sus enlaces. Ambos cambios de OpenSpec pasaron la validación estricta.

## Alcance de seguridad

| Referencia | Evidencia | Límite o pendiente |
| --- | --- | --- |
| OWASP Top 10 A01, MITRE ATT&CK T1078 y CIS Controls 6 | InventoryRaciTest e InventoryRaciEditTest comprueban visibilidad, acceso del OSI, permiso sobre el inventario y rechazo de otros perfiles y recursos ajenos. La autorización se aplica en el servidor. | Se verificaron las rutas implicadas y el alcance de sus recursos. |
| OWASP Top 10 A04, MITRE ATT&CK T1565.001 y CIS Controls 3 | La operación contrasta ambos cargos anteriores bajo bloqueo y escribe el par en una transacción. Las pruebas cubren edición simultánea, datos incompletos, separación de cargos, conservación de actividades y servicios y ausencia de escrituras parciales. | Los conflictos históricos quedan identificados hasta su corrección autorizada. |
| CIS Controls 8 y MITRE ATT&CK T1565.001 | Las pruebas de integridad contrastan identificadores anteriores y nuevos de propiedad y custodia sin revelar nombres. Tras los recorridos finales, la verificación de cobertura y cadena validó 1571 eventos frente al comprobante previo. | El comprobante se guardó en el entorno efímero. Quedan fuera la custodia externa del sello y una certificación integral del sistema. |

## Ampliación de consulta e información en filas automáticas

- Antes de implementar C e I, fallaron 11 pruebas de Pest por campos ausentes y envíos incompletos aceptados, cinco de Vitest por los valores del editor y la búsqueda, y el recorrido de proveedor de Playwright por la ausencia del selector de consulta. Tras incorporar las columnas, la prueba de eventos confirmó que ambos identificadores todavía quedaban ocultos. Una prueba adicional detectó nombres de proveedor innecesarios en la bitácora funcional de esta operación.
- Pasaron 370 pruebas de regresión en Pest con 7621 aserciones. Después de ajustar la comprobación de ausencia de nombres para el análisis estático, se repitieron 38 pruebas específicas con 585 aserciones. Pasaron las 425 pruebas de Vitest, la comprobación de tipos, la compilación, Pint sobre 12 archivos y Larastan.
- Pasaron 16 recorridos de Playwright en escritorio y móvil. Se repitió el de proveedor en ambos tamaños al restringir los campos de la bitácora. Los recorridos cubren las cuatro letras en las tres clases de fila, la persistencia al recargar, la retirada individual y la conservación de la actividad y del servicio.
- OWASP A01, MITRE ATT&CK T1078 y CIS Controls 6. El servidor limita C e I al editor autorizado de la matriz, valida tipo y permisos sobre la ficha y conserva los permisos específicos de cada operación. Las pruebas comprueban la denegación incluso con permisos de inventario y los ámbitos de las vacantes.
- OWASP A04, MITRE ATT&CK T1565.001 y CIS Controls 3 y 8. Se contrastan los valores previos bajo bloqueo, se rechazan pares incompletos y se verifica que una petición anterior sin C ni I conserve ambos cargos. Se verifican los identificadores antes y después del cambio en los tres tipos de ficha y se excluyen los nombres del proveedor en la operación RACI. La verificación final del entorno aislado confirmó 1672 eventos y el comprobante anterior al recorrido. La prueba no evalúa la custodia externa del sello.

## Información general por fila

- Antes de implementar la regla fallaron 12 pruebas de inventario e integridad y 5 de actividades manuales en Pest. En Vitest fallaron 9 de 25 pruebas. Playwright reprodujo la ausencia de la opción al editar un proceso.
- Tras implementar la regla pasaron las 47 pruebas específicas de inventario e integridad con 750 aserciones, las 5 de actividades manuales con 64 aserciones y las 25 de interfaz RACI.
- Como regresión pasaron 384 pruebas de Pest con 7850 aserciones en los módulos afectados y las 431 pruebas de Vitest de 69 archivos. Pasaron la comprobación de tipos, la compilación, Larastan y Pint sobre 16 archivos.
- Pasaron 18 recorridos de Playwright entre escritorio y móvil. Se verificaron la selección y la vista previa, la recarga de la matriz, la exclusión de cargos ya asignados, la retirada de la regla y el caso de una actividad sin destinatarios adicionales. El lector del manual verificó 11 capítulos, 108 apartados y 49 enlaces.
- La versión local de compatibilidad superó 38 pruebas con 837 aserciones, la comprobación de tipos y la compilación. La migración específica conserva las asignaciones y deja la regla desactivada en todas las filas anteriores. Las pruebas de los perfiles y de la cadena de eventos de la rama se ejecutaron en entornos aislados.
- OWASP A01, MITRE ATT&CK T1078 y CIS Controls 6. Se comprobaron la edición autorizada, la denegación por permisos y la conservación del ámbito de cada ficha. La información general usa el catálogo de cargos de la organización. La I derivada no otorga permisos ni genera vacantes o revisiones de acceso masivas.
- OWASP A04, MITRE ATT&CK T1565.001 y CIS Controls 3 y 8. Se verificaron la exclusión mutua entre selección individual y general, el control de cambios concurrentes, la conservación de datos en peticiones anteriores, el registro de transiciones y la lista histórica de las actividades cerradas. Se comprobaron la cobertura y la cadena de 1650 eventos frente al comprobante anterior a los recorridos aislados. Quedan fuera la custodia externa del sello y la certificación de lectura. La marca I identifica a quién informar y no envía comunicaciones.

## Selección múltiple y excepciones

### Ciclos TDD

- En Pest, antes de implementar, fallaron ocho casos de persistencia e integridad, nueve de fichas y ocho de actividades. Faltaban los vínculos y el servidor esperaba valores individuales. Tras implementarlos, pasaron los grupos de pruebas. Dos casos adicionales reprodujeron el error del historial que atribuía cambios de distribución al propietario. Ambos pasaron al distinguir los cambios de responsabilidades.
- Vitest detectó 14 casos pendientes y luego pasaron los 32 de RACI. Playwright detectó la ausencia de los controles. Otro recorrido falló al comprobar la empresa en la confirmación de exclusión. Una vez corregido, el diálogo distinguió el elemento y la actividad en escritorio y móvil.
- En las reasignaciones externas fallaron seis escenarios de Pest. Tras incluir la I principal y las adicionales en la validación de la ficha, del lote y de la incorporación y su reversión, pasaron esos seis y tres regresiones con 183 aserciones. En Vitest se verificó primero la pérdida del motivo del rechazo del lote, y después la conservación del error de campo para 422 y del mensaje genérico para 403.

### Seguridad y alcance

| Referencia | Evidencia | Límites |
| --- | --- | --- |
| OWASP A01, MITRE ATT&CK T1078, CIS Controls 6 | Las pruebas de permisos de la matriz, proveedores e inventario verifican el rechazo de ediciones sin autorización. La regla general y las excepciones quedan fuera de las vacantes y las revisiones de acceso por asignación explícita. | Informar a un cargo no concede acceso ni envía avisos. La lectura se confirma en el flujo documental. |
| OWASP A04, MITRE ATT&CK T1565.001, CIS Controls 3 y 8 | Las pruebas de fichas, actividades y eventos verifican las claves de cada vínculo, el bloqueo de ediciones obsoletas, el rechazo de mezclas de formatos y los cambios de distribución con identificadores y actor. El historial conserva la selección al cerrar la versión. | La comprobación de la cadena usa un sello del entorno de ensayo. La custodia externa del sello y una certificación integral quedan fuera de la prueba. |

### Comprobaciones de compatibilidad

El montaje local anterior conserva su política de acceso y bitácora funcional. Se comprobó el cambio de esquema de las listas y la conservación de las asignaciones sin reemplazar datos. En una base de ensayo con ese esquema pasaron 59 pruebas de fichas y actividades y dos de incorporación. Tres comprobaciones que requieren el esquema de perfiles y la revisión de accesos corresponden a la rama completa. La migración de captura de eventos depende de la bitácora técnica de esa rama y se valida con ella en el entorno aislado.

### Regresión y verificación final

- Pasaron las 1050 pruebas completas de Pest con 28 633 aserciones en PostgreSQL aislado y las 439 pruebas de Vitest en 69 archivos. Pasaron TypeScript, la compilación, Larastan y Pint sobre 749 archivos. Vite advirtió sobre el tamaño de algunos paquetes. El lector del manual verificó 11 capítulos, 108 apartados y 49 destinos de enlace.
- Playwright aprobó 48 recorridos en escritorio y móvil y, tras el ajuste del lote, otros 12 con repeticiones. Se comprobó la elección de varios cargos, la búsqueda por teclado y Escape, el alta posterior de un cargo, la diferencia entre lista específica y regla general, la persistencia, la cancelación y la reincorporación de excepciones. Los recorridos incluyen comprobaciones automáticas de accesibilidad y de contraste en modo oscuro.
- El comando de verificación comprobó la cobertura y la cadena de 3580 eventos y validó el comprobante tomado antes de las dos rondas de navegador. Estos resultados corresponden al entorno aislado de pruebas de la rama.

## Selección mediante el bloque completo del cargo

- Antes del ajuste, Playwright reprodujo en escritorio y móvil que el clic y el toque sobre el espacio libre cerraban la lista sin marcar la casilla. La revisión posterior de accesibilidad detectó también la diferencia entre el texto visible y el nombre accesible del botón vacío. Se corrigieron ambos casos.
- Pasaron los 22 recorridos de Playwright de matriz, procesos, proveedores e inventario en escritorio y móvil. El nuevo caso comprueba en los tres selectores que el área de la casilla coincide con el bloque, el cambio al pulsar el nombre, el borde o la marca, la conservación de la búsqueda, el recuento y las teclas Espacio y Escape. Se revisó la accesibilidad con el desplegable abierto.
- Pasaron 439 pruebas de Vitest, la comprobación de tipos, la compilación y la validación de enlaces del manual. El ajuste es de presentación y conserva las reglas de permisos y de distribución de cargos. Las comprobaciones se realizaron con datos sintéticos sin modificar las asignaciones locales.

### Espacio tras una selección táctil

- En Chromium móvil, la tecla Espacio dejó marcada la casilla después de tocarla en 3 de 12 repeticiones. Una prueba aislada con una casilla HTML reprodujo la pérdida del clic al mantener Espacio inmediatamente después del toque.
- Antes del cambio fallaron las dos ejecuciones con la pulsación de 220 ms. La duración simula mantener la tecla presionada. Se conserva la comprobación de la pulsación breve.
- Con el cambio pasaron las siete repeticiones de escritorio y las siete de móvil en la integración de dependencias. Cada recorrido verifica consultados, informados y excepciones. Se comprueban la repetición de la tecla, la cancelación al perder el foco, el filtro y el retorno al selector. También pasaron los tipos y las 451 pruebas de Vitest.
- El selector utiliza el mismo clic de la casilla para ratón, toque y teclado. El cambio no modifica las autorizaciones del servidor. La comprobación se hizo en Chromium con pantalla móvil emulada y queda pendiente contrastarla en un dispositivo físico.
