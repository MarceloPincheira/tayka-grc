# Trabajo diario en Tayka GRC

## ¿Qué tengo que resolver?

Abre [Mi trabajo](http://localhost:8080/mi-trabajo) en la barra lateral y elige **Agenda**. Cada entrada lleva al registro en el que puedes actuar. **Bandeja** conserva los avisos. Si ya leíste un aviso, la entrega asociada sigue en la agenda hasta que se resuelva o cambie tu responsabilidad.

| Entrada | Cuándo aparece | Cuándo deja de aparecer |
| --- | --- | --- |
| Acción asignada | Tienes el cargo vigente en la sociedad y permiso para ver la acción. | El avance llega al 100 % o pierdes la asignación o el permiso. |
| Entregar evidencia | Tienes una solicitud abierta u observada a tu cargo. | Presentas la evidencia. Vuelve si el revisor pide corregirla. |
| Revisar evidencia | Hay una versión confirmada en revisión y te corresponde decidir. | La apruebas, la observas o dejas de estar habilitado. |
| Resolver prórroga | Hay una solicitud pendiente y puedes decidir según las reglas del alcance y la separación de funciones. | Se decide la prórroga o se aprueba la evidencia. |
| Confirmar lectura | La versión está publicada y vigente y requiere tu confirmación. | Confirmas la lectura o la versión deja de aplicar. |
| Aprobar documento | La última versión confirmada está en revisión y tienes permiso para decidir. | Se resuelve la revisión o la versión queda sustituida. |

La agenda muestra los vencimientos más próximos primero, incluidos los atrasados. Las decisiones sin fecha propia quedan al final como **Sin plazo**. El plazo para entregar un respaldo pertenece a quien lo presenta. Si se entrega a tiempo y la revisión continúa al día siguiente, el revisor no queda en mora.

En **Semana** y **Mes** usa las flechas para cambiar de período y **Hoy** para regresar a la fecha del sistema. La semana va de lunes a domingo. Vuelve a **Agenda** para ver los pendientes sin plazo.

## Encontrar un registro

Pulsa **⌘K** en Mac o **Ctrl+K** para ir al buscador de la cabecera. El atajo se suspende cuando estás escribiendo en un campo o tienes abierto un diálogo. En el móvil, toca el buscador.

1. Con el campo vacío puedes repetir una búsqueda reciente o borrar el historial de búsquedas de la pestaña.
2. Escribe al menos dos caracteres. El menú muestra secciones y coincidencias que puedes consultar. Toca una opción o usa las flechas y **Enter** para abrirla.
3. Para consultar la lista completa, elige **Ver todos los resultados** o pulsa **Enter** desde el campo. **Esc** cierra las sugerencias.

![Resultados de «portal» en el buscador global con servicios, controles y una auditoría](manual/imagenes/busqueda-global.png)

Los filtros de empresa y tipo se aplican a todos los resultados autorizados. Cada página contiene hasta 100 coincidencias. Puedes cambiar de página y recargar la dirección sin perder los filtros. El acceso al registro se valida de nuevo al abrirlo.

## Seguir un respaldo

1. En **Riesgos**, abre el escenario. Si la última evaluación residual tiene una brecha de verificación, **Controles sin respaldo vigente** identifica los controles que puedes consultar. Cuando el alcance ya terminó, el enlace usa la fecha de la evaluación. La puntuación histórica se conserva.
2. En **Controles**, consulta la aplicación por empresa y servicio. **Solicitudes abiertas** reúne las entregas pendientes, observadas o en revisión de esa decisión. Abre la existente antes de solicitar otra.
3. En **Evidencias**, filtra el lote. Si se aprobaron ocho solicitudes de diez, filtrar las dos pendientes conserva el avance de ocho de diez. El cálculo solo incluye las sociedades y solicitudes que puedes ver.
4. Dentro de la ficha, **Anterior** y **Siguiente** recorren la lista filtrada. Al cerrar vuelves a la posición original. Si la fila desapareció porque cambió de estado, el foco vuelve a la búsqueda.

## Cambiar de perspectiva y conservar el alcance

En **Resumen → Perspectiva del panel**, elige una vista habilitada para tu cuenta. El oficial puede empezar por las brechas de control. Dirección llega a indicadores, auditoría a los hallazgos y la persona responsable a sus entregas. La selección cambia la prioridad de la información. Los permisos y las asignaciones vigentes determinan qué datos se consultan.

La navegación lateral conserva la empresa entre Resumen, Inventario y Controles. El servicio se conserva entre Resumen y Controles, que comparten el identificador del alcance. Al filtrar una sociedad en Controles, la verificación del grupo sigue considerando todas las aplicaciones pertinentes. El aviso **Alcance parcial** indica que no puedes abrir todas las aplicaciones. Un resultado local favorable por sí solo es insuficiente para dar por cubierto el grupo.

## Volver a una consulta

- En la búsqueda, usa **Añadir a favoritos**. Al abrir una coincidencia se guarda como reciente. En **Resumen → Favoritos y recientes** puedes volver a los registros o quitar la marca. Cada cuenta conserva hasta veinte recientes además de sus favoritos. Se vuelven a consultar los permisos para recuperar los títulos.
- Abre **Historial** en una coincidencia para revisar quién hizo cada cambio, cuándo y con qué efecto. Si existen datos históricos, verás el cargo que tenía el autor en esa fecha y los cambios de responsable. En controles y riesgos también puedes consultar las evaluaciones vinculadas. Cada adjunto requiere permiso propio, que se comprueba de nuevo al descargarlo.
- En **Inventario → Vistas guardadas**, selecciona filtro, orden y detalle y dale nombre a la vista. Puedes editarla o eliminarla. Las preferencias se guardan por cuenta y sección de activos, procesos, servicios, contratos o integraciones. Cuando el ámbito deja de estar autorizado, la vista queda bloqueada. Para volver a trabajar elige una empresa permitida.

## Cambios de inventario

Al editar un activo, el borrador privado permite recuperar o descartar el trabajo pendiente. Al restaurar, revisa los datos y guarda la ficha para aplicar el cambio. Si alguien actualizó el activo, vuelve a abrirlo y concilia las diferencias. Los campos admitidos están definidos en [AssetDraftData](../app/Workspace/Data/AssetDraftData.php).

Para cambiar un responsable en varios activos, selecciona hasta cien, elige el nuevo cargo y comprueba la lista antes de confirmar. La vista previa pertenece a tu cuenta y caduca en quince minutos. En la confirmación se comprueban de nuevo el permiso y la versión de cada activo. Revisa los elementos omitidos y genera otra vista previa para los que deban cambiar. Una confirmación consumida no se puede reutilizar.
