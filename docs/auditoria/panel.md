# 28. Panel ejecutivo y operaciones compartidas

## 28. Panel ejecutivo

**Criterio.** Dirección debe poder explicar cifras a una fecha, filtrar la cartera y llegar al origen sin acceder a otra filial ni perder el denominador del grupo. El permiso de panel por sí solo no abre los expedientes de los módulos.

**Recorrido.** En Resumen, elige país, empresa, alcance y período. Selecciona Aplicar y abre una tarjeta. En Controles despliega el desglose por servicio, implementación, verificación e historial de madurez. Una filial con varios servicios aplicables cuenta una vez, al completarlos todos. El porcentaje corporativo conserva todas las filiales aplicables aunque el filtro reduzca el detalle.

En Riesgos, el umbral opcional compara el puntaje residual con el máximo de cada escala. Con escala 5, un puntaje 20 alcanza el 80 %. Se conserva la última evaluación hasta la fecha de corte, incluso si es previa al inicio del período. En un empate de fecha se toma el último registro. Abre el riesgo para ver sus decisiones y acciones autorizadas. Incidentes incluye los hallazgos. Acciones separa el plazo interno de los compromisos externos pendientes. Un gestor puede registrar por empresa KPI, KRI y OKR y sus mediciones periódicas. Los umbrales son opcionales.

**Evidencia.** [WorkspaceTest](../../tests/Feature/WorkspaceTest.php) contrasta dos países, lectura sin edición, vencimiento, medición repetida, fechas, umbral y restricciones por registro. La lectura de evaluaciones pasó de 51 consultas para 51 riesgos a una consulta en la misma prueba. El cálculo de verificación comparte el corte de la matriz. Los identificadores de archivos del cálculo interno no se incluyen en las cifras enviadas al navegador.

**Límites.** La fecha de corte limita las evaluaciones. El estado actual de acciones e incidentes no constituye una reconstrucción histórica de cada cambio de estado. Los indicadores se configuran por empresa. Verificar umbrales, asignaciones y resultados esperados con datos aprobados por dirección antes de usar el panel en producción.

## Búsqueda y comunicaciones

Consulta con dos o más caracteres. Se combinan coincidencias aproximadas y sin acentos, hasta 100 por relevancia en el conjunto de módulos. Se aplican los permisos antes del límite. Un activo y un servicio con el mismo número son objetos diferentes. Los permisos individuales antiguos sin tipo requieren revisión y nueva concesión.

La bandeja se calcula con los permisos actuales. Una pregunta deja de aparecer si vence la relación con el área o se reasigna. El aviso de pausa de una recurrencia se dirige al oficial. En Comunicaciones, el oficial puede configurar los canales por empresa. Al cerrar el chat se conserva la lectura del historial autorizado. Las notas privadas quedan separadas. Un enlace de Slack se registra como referencia. La validación local no implica la entrega de mensajes externos ni acredita una autorización de Slack.

[NoticeVisibilityTest](../../tests/Feature/NoticeVisibilityTest.php) verifica la entrega, el contador, la paginación y la caducidad. [WorkspaceTest](../../tests/Feature/WorkspaceTest.php) comprueba notas, chat, recordatorios, consultas y prioridad entre módulos con más de 100 coincidencias.

## Intercambio Excel

Sigue la [guía de intercambio](../intercambio.md). Para comprobar un rechazo, importa una fila inválida, descarga el detalle, corrige la fila y vuelve a cargarla. Revisa origen, cambios y reversión antes de confirmar. [ExchangeTest](../../tests/Feature/Exchange/ExchangeTest.php) cubre permisos al descargar, límites por empresa, fórmulas, agrupación, cargas parciales, conflictos de reversión y confidencialidad de referencias. La prueba usa archivos sintéticos. El catálogo y las licencias de cada marco deben validarse con sus responsables.

Para repetir las tres suites en PostgreSQL aislado ejecuta desde la raíz del proyecto

```sh
docker compose exec -T web vendor/bin/pest --colors=never tests/Feature/WorkspaceTest.php tests/Feature/NoticeVisibilityTest.php tests/Feature/Exchange
```

La primera ejecución conjunta tras las correcciones pasó 27 pruebas y 809 aserciones.
