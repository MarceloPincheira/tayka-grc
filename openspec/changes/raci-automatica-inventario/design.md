## Context

La matriz por cargo de GRC-alcance-funcional.md y la arquitectura de Tayka-GRC-arquitectura.md separan actividades manuales y consultas de inventario. La aclaración del propietario del producto sustituye la propuesta inicial de obtener los cargos de servicios y contratos.

## Goals / Non-Goals

Asignar cargos en la ficha corporativa del proveedor. Mantener independientes la responsabilidad de cada prestación, el historial manual y los permisos por empresa.

## Decisions

- Dos claves foráneas opcionales a cargos en proveedores. No se infieren relaciones de los responsables de servicios o contratos. La propiedad y custodia requieren cargos distintos cuando ambas están asignadas.
- Usar la operación corporativa de alta y la edición de identidad con revisión, transacción y bitácora. Conservar los valores omitidos en integraciones anteriores.
- Mostrar vacantes corporativas como las de RACI. La matriz devuelve al OSI los cuatro cargos. El inventario muestra propiedad y custodia al lector autorizado del proveedor.
- Construir una fila identificada por tipo e identificador al leer cada activo, proceso y proveedor. Separar los identificadores manuales y guardar C e I en dos claves foráneas opcionales a cargos en cada una de las tres tablas, sin inferir datos de actividades. Proteger la reversión cuando existan asignaciones. Escribir actividades al abrir la página crearía versiones artificiales y revisiones de acceso.

## Risks / Trade-offs

- Acceso fuera del perfil → mantener las políticas del servidor y verificar las denegaciones.
- Pérdida de cambios → validar revisión, diferenciar ausencias y valores nulos, probar entradas antiguas y formularios.
- Desbordamiento móvil → circunscribir a la tabla el desplazamiento y las etiquetas accesibles.

## Migration Plan

Añadir la propiedad y custodia del proveedor, y después las columnas opcionales C e I de activos, procesos y proveedores antes de desplegar cada versión. Cada migración conserva los cargos ya existentes y deja vacíos los que incorpora. Para volver a una versión anterior se puede conservar el esquema aditivo. Bloquear la retirada de columnas con datos.

## Separación de funciones

Validar el estado resultante en el servidor y anticiparlo en los formularios. Los registros preexistentes se conservan con una señal de revisión y un filtro. No se elige otro cargo para una ficha sin una decisión del OSI. Los procesos se incluyen para poder revisar la separación en los tres tipos.

## Edición de inventario desde la matriz

Un diálogo para filas automáticas edita R, A, C e I. El editor envía los cuatro valores anteriores y los cuatro nuevos. Los clientes anteriores que omiten las dos parejas de C e I conservan los valores vigentes. Cada cargo opcional que se envía requiere su valor previo. Una operación restringida a los tres tipos comprueba el permiso funcional y la política propia del inventario. Bloquea la fila, verifica los valores previos enviados y reutiliza la reasignación de inventario o la edición corporativa de proveedor con su revisión vigente. Se admiten bajas de cargos opcionales de proveedores y de la custodia de proceso. La respuesta actualiza las propiedades de Inertia. Las versiones de actividades se mantienen independientes. Solo la ruta de RACI permite escribir C e I. Incluir estos cargos en vacantes por empresa o corporativas según la ficha y en la evidencia de eventos mediante sus identificadores.

Las actividades manuales usan el identificador de la versión que se abrió. El servidor compara ese identificador con el registro vigente al bloquear la ficha. Una distribución idéntica mantiene la versión actual. El selector de reasignación individual de procesos distingue la ausencia de elección de la decisión explícita de retirar el custodio.

## Información a todos los demás cargos

Una opción en el selector I permite activar el reparto general por fila. El editor indica cuántos cargos quedarán incluidos y permite consultar sus nombres antes de guardar. En la matriz se muestra la regla y se dibuja I en las columnas correspondientes. La búsqueda y el orden usan las mismas asignaciones que las celdas.

Un booleano inform_all_others, inicialmente falso, distingue la regla de un cargo concreto y de la ausencia de I. Se excluyen los identificadores de R, A y C del catálogo organizacional, incluso cuando alguien cambia R o A desde Inventario. Se admite un conjunto vacío y se incluyen cargos nuevos al consultar de nuevo. En una versión manual se conserva la lista efectiva de identificadores al cerrarla. Mantener la exclusión entre personas y cargos de las versiones históricas.

Al editar inventario se compara previous_inform_all_others bajo el mismo bloqueo que las asignaciones de la ficha. El modo general requiere I individual nulo. Un formulario antiguo puede conservar la regla al omitir la edición de I, pero no desactivarla accidentalmente. Un cambio de modo se registra incluso si el identificador individual sigue nulo. Las consultas de vacantes y revisiones de acceso siguen usando únicamente asignaciones explícitas. La cobertura general no crea obligaciones de titularidad ni demuestra recepción o lectura.

## Distribución múltiple y exclusiones

El editor comparte un selector múltiple accesible y las tres opciones de I. Las listas completas de identificadores de consulta, información y excepción se tratan como conjuntos ordenados. En inventario se comparan también sus listas anteriores bajo bloqueo. La exclusión directa reutiliza el guardado de la fila con confirmación y la misma protección. La lista explícita y la regla general son excluyentes. El editor descarta selecciones incompatibles al cambiar de modo. Solo la regla general suma cargos nuevos. La vista previa, la matriz y el cierre descuentan los mismos cargos.

Se conserva el primer C y el primer I específico en las claves existentes. Una relación con claves foráneas a la fila y al cargo guarda los C e I adicionales y las excepciones, sin copiar destinatarios implícitos. Se distingue la ausencia explícita de I en una actividad de una petición antigua incompleta. Las asignaciones antiguas siguen siendo legibles sin reescritura. Los formularios antiguos no pueden perder selecciones múltiples. La transacción protege el cambio de las claves y sus relaciones, la revisión y la evidencia de auditoría. Los cambios solo de excepciones son cambios efectivos. El historial manual conserva sus vínculos y congela solo los destinatarios efectivos de la regla general al cerrarse. La reversión se protege frente a datos incompatibles.

### Cambios desde otras pantallas

En la ficha, el lote y la incorporación de datos se comprueban las I específicas ya guardadas antes de cambiar R o A. La validación incluye las claves principales y los vínculos adicionales. Si hay una coincidencia nueva, se indica que la reasignación debe hacerse con la lista de informados en la matriz. Así el OSI decide cómo redistribuir los cargos sin que otra pantalla borre participantes. Se mantienen las excepciones al cambiar el custodio o el propietario. La confirmación del lote vuelve a validar cada fila y conserva el tratamiento de las filas obsoletas. Los errores de permiso se muestran sin datos de la ficha.

### Área de selección de cargos

La casilla nativa ocupa el bloque resaltado completo, como en las celdas seleccionables de la matriz de riesgos. La marca visual refleja su estado. Una única interacción controla la selección sin duplicar eventos de la etiqueta ni cambiar las reglas de asignación.
