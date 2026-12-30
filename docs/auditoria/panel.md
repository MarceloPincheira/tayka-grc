# 28. Panel ejecutivo y operaciones compartidas

## 28. Panel ejecutivo

**Criterio.** Dirección debe poder explicar cifras a una fecha, filtrar la cartera y llegar al origen sin acceder a otra filial ni perder el denominador del grupo. El permiso de panel por sí solo no abre los expedientes de los módulos.

En **Resumen → Filtros del panel**, elige país, empresa, alcance y período. Selecciona **Aplicar**. En la tarjeta **Controles**, despliega el desglose por servicio, implementación, verificación e historial de madurez. Una filial con varios servicios aplicables cuenta una vez, al completarlos todos. El porcentaje corporativo conserva todas las filiales aplicables aunque el filtro reduzca el detalle.

Si cambias **Hasta** y el alcance elegido queda fuera de su vigencia o aún no tenía decisiones visibles, el panel te avisa y selecciona **Todos**. Al aplicar los filtros se consultan los alcances permitidos para la nueva fecha. Puedes elegir uno de ellos al volver a abrir los filtros.

**Incidentes** incluye los hallazgos. **Acciones** separa el plazo interno de los compromisos externos pendientes. Un gestor puede registrar por empresa KPI, KRI y OKR y sus mediciones periódicas. Los umbrales son opcionales.

Para plazos internos y externos se compara el vencimiento con **Hasta**, o con hoy si está vacío. Solo vencen los anteriores a esa fecha. Un corte explícito excluye las acciones y los compromisos registrados después de ese día. Si falta la fecha de alta, se utiliza la de vencimiento. El avance y el estado son los vigentes.

**Ver origen** consulta la empresa y el período guardados en la medición automática. El recuento puede cambiar por altas o correcciones posteriores. El detalle muestra los registros disponibles al consultar, mantiene el valor original y advierte si varía el total. Un total idéntico no garantiza que coincidan todos los registros. Las [pruebas de origen](../../tests/Feature/Workspace/MeasurementSourceTest.php) cubren permisos, filtrado y paginación.

### Comparar las matrices de riesgo

1. Comprueba el alcance. La matriz combina las empresas autorizadas para el panel con los escenarios que puedes consultar en **Riesgos**. Si eliges un servicio en **Alcance**, se incluyen los riesgos vinculados a controles visibles de ese alcance.
2. Fija **Hasta** para consultar el corte. Si lo dejas vacío, se usa hoy. El panel toma la última evaluación de cada fase hasta ese día, aunque sea anterior a **Desde**. En caso de empate se usa la registrada en último lugar. Las simulaciones privadas quedan fuera.
3. En **Matriz de riesgos**, alterna **Inherente** y **Residual actual**. El panel muestra inicialmente el residual salvo que solo existan inherentes. Si hay varios métodos o escalas, selecciona la combinación que quieres examinar. El total de evaluados reúne todas las combinaciones de la fase y el selector indica cuántos corresponden a cada una.
4. Selecciona una celda con contador. Comprueba los nombres, puntajes y máximos sin cambiar los filtros ni el corte. En activos los ejes son amenaza y vulnerabilidad. En procesos el residual conserva los ejes del inherente. El color corresponde al producto de los ejes de la celda. Las bandas de color son orientativas.
5. Abre la tarjeta **Riesgos** para revisar **Última evaluación residual**, ordenada por porcentaje del máximo de cada escala. La ficha enlazada muestra los datos vigentes del escenario. Pulsa **Volver al resumen** para regresar desde la tarjeta a las matrices.

### Conciliar contadores y umbrales

| Indicador | Interpretación al corte |
| --- | --- |
| Sin evaluar | Falta tanto el inherente como el residual. |
| Sin residual | Solo existe el inherente. Se cuenta en la matriz inherente. |
| Sin inherente | Solo existe el residual. Se cuenta en la matriz residual. |
| Verificación pendiente | Algún control usado en el residual carece de respaldo verificado al corte. El escenario sigue en su celda y puede tener además otra marca. |

Por ejemplo, con un escenario sin evaluación, uno con solo inherente y uno con ambas fases, se ven dos inherentes y un residual. Si vence el respaldo del último escenario, también aparece una verificación pendiente. El total de riesgos sigue siendo tres.

El filtro opcional **Umbral crítico residual (%)** admite enteros del 1 al 100. El panel marca **Crítico** al alcanzar o superar ese porcentaje del máximo. La matriz simple usa el cuadrado de la escala, el método por activo usa 80 y el método por proceso usa 25. El umbral destaca los casos en la tarjeta y su detalle sin excluir los demás escenarios.

Al comparar con un [ciclo de evaluación](../riesgos-y-diligencia.md#organizar-un-ciclo-de-evaluación), comprueba tres diferencias.

| Aspecto | Panel ejecutivo | Ciclo de evaluación |
| --- | --- | --- |
| Escenarios y fechas | Riesgos autorizados según los filtros y última evaluación hasta el corte. | Selección explícita de una empresa y un método. Solo cuentan evaluaciones dentro del período hasta la fecha de consulta o de cierre. |
| Respaldo | Verificación a la fecha de corte. | Verificación vigente durante la revisión y el cierre. El informe cerrado conserva ese resultado. |
| Residual de 10/25 con umbral del 40 % | Aparece **Crítico** porque alcanza el umbral. | Queda en el límite. **Sobre el umbral** exige superarlo. |

### Evidencia y límites de la consulta

[WorkspaceTest](../../tests/Feature/Workspace/WorkspaceTest.php) comprueba filtros, permisos por registro, fechas y lectura conjunta de evaluaciones. [RiskOriginTest](../../tests/Feature/Risk/RiskOriginTest.php) verifica las escalas y el corte del panel. [RiskCycleTest](../../tests/Feature/Risk/RiskCycleTest.php) cubre la vigencia del respaldo, el desempate, el cierre y los permisos del informe. Las [pruebas de contadores](../../tests/frontend/risk-cycles.test.ts) y los recorridos de [panel](../../tests/browser/ux-dashboard.spec.ts) y [ciclos](../../tests/browser/ux-risk-cycles.spec.ts) permiten contrastar cifras y navegación con datos sintéticos.

La consulta omite los identificadores de los archivos usados en el cálculo. El estado actual de acciones e incidentes no reconstruye todos los cambios históricos. Antes de usar el panel para informar a dirección, comprueba el alcance, la fecha de corte y los umbrales acordados.

## Búsqueda y comunicaciones

Consulta con dos o más caracteres. Se combinan coincidencias aproximadas y sin acentos, hasta 100 por relevancia en el conjunto de módulos. Se aplican los permisos antes del límite. Un activo y un servicio con el mismo número son objetos diferentes. Los permisos individuales antiguos sin tipo requieren revisión y nueva concesión.

La bandeja se calcula con los permisos actuales. Una pregunta deja de aparecer si vence la relación con el área o se reasigna. El aviso de pausa de una recurrencia se dirige al oficial. En Comunicaciones, el oficial puede configurar los canales por empresa. Al cerrar el chat se conserva la lectura del historial autorizado. Las notas privadas quedan separadas. Un enlace de Slack se registra como referencia. La validación local no implica la entrega de mensajes externos ni acredita una autorización de Slack.

[NoticeVisibilityTest](../../tests/Feature/Support/NoticeVisibilityTest.php) verifica la entrega, el contador, la paginación y la caducidad. [WorkspaceTest](../../tests/Feature/Workspace/WorkspaceTest.php) comprueba notas, chat, recordatorios, consultas y prioridad entre módulos con más de 100 coincidencias.

## Intercambio Excel

Sigue la [guía de intercambio](../intercambio.md). Para comprobar un rechazo, importa una fila inválida, descarga el detalle, corrige la fila y vuelve a cargarla. Revisa origen, cambios y reversión antes de confirmar. [ExchangeTest](../../tests/Feature/Exchange/ExchangeTest.php) cubre permisos al descargar, límites por empresa, fórmulas, agrupación, cargas parciales, conflictos de reversión y confidencialidad de referencias. La prueba usa archivos sintéticos. El catálogo y las licencias de cada marco deben validarse con sus responsables.

Para repetir las tres suites en PostgreSQL aislado ejecuta desde la raíz del proyecto

```sh
docker compose exec -T web vendor/bin/pest --colors=never tests/Feature/Workspace/WorkspaceTest.php tests/Feature/Support/NoticeVisibilityTest.php tests/Feature/Exchange
```

La primera ejecución conjunta tras las correcciones pasó 27 pruebas y 809 aserciones.
