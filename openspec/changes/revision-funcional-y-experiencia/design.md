## Context

El panel consulta varias fuentes con distinta profundidad histórica. El listado desmonta la tabla al entrar en una ficha y las matrices pequeñas reservan un ancho fijo.

## Goals / Non-Goals

Preservar la intención de consulta, explicar límites y evitar pérdida de trabajo. La revisión mantiene las fuentes de negocio y los permisos. Quedan fuera la limpieza de datos de demostración y la reconstrucción de estados que nunca se almacenaron.

## Decisions

- Comparar por proporción del máximo, como en el panel. Conservar el puntaje y máximo visibles.
- Mantener el estado de la consulta en el contenedor de la lista y aceptar solo parámetros de contexto conocidos. Aplicar los permisos del servidor en cada consulta.
- Consultar el origen de mediciones bajo demanda y señalar diferencias si cambió la fuente. Distinguir el avance vigente del corte de plazos.
- Adaptar las escalas grandes conservando posiciones reales y proteger ediciones antes de navegar.

## Risks / Trade-offs

Los registros de origen pueden cambiar o dejar de estar autorizados. El valor guardado se conserva y el detalle se limita al acceso vigente. Las etiquetas y los estados vacíos deben funcionar también al cambiar de empresa.
