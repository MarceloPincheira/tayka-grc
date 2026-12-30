## Context

El diálogo, el recuadro de lectura y la plantilla acumulan espacio lateral. Los porcentajes de relleno toman como referencia el contenedor incluso al superar el ancho del papel.

## Goals / Non-Goals

Usar las medidas de la plantilla en la lectura web. La vista PDF sigue siendo la referencia para tipografía exacta, saltos de página y pies repetidos.

## Decisions

Reservar ancho para el papel y las barras de desplazamiento en los diálogos documentales. Dejar el encuadre a la plantilla y limitar los márgenes al valor configurado en milímetros. Mantener el ajuste móvil y el desplazamiento vertical de la ficha. Evitar escalar el texto o generar un PDF nuevo al abrir.

Centralizar la selección de versión en Documentos. La entrada determina la sección inicialmente desplegada. Conservar un único diálogo al cambiar de edición y renovar el contenido asociado a la versión. Reutilizar el historial autorizado de la ficha. La transcripción se muestra dentro de ella, con una única consulta de huellas y con protección al editar. Los enlaces externos al listado mantienen su alcance.

## Risks / Trade-offs

Probar la hoja y la tabla en navegador real, incluido móvil. Conservar las rutas y políticas de lectura, la confirmación explícita y la verificación de integridad. Comprobar que solo se enumeran las versiones recibidas y que abrir un archivo sin copia no inicia escrituras (OWASP A01, MITRE ATT&CK T1078, CIS 6 y 16).
