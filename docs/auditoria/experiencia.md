# Experiencia de uso

## Recorridos por perfil

- **Oficial.** Abre Resumen y pulsa Tab para llegar a «Saltar al contenido». En móvil abre el menú, recorre sus opciones con Tab, pulsa Escape y comprueba que el foco vuelve al botón. Entra a Bandeja con el teclado. El contenido recibe el foco tras la navegación. La sección activa se anuncia en el menú.
- **Dirección.** En el teléfono, los indicadores aparecen antes de desplegar los filtros. «Filtros del panel» muestra los valores aplicados. Al abrir el detalle de cobertura se conservan país, empresa, alcance y fecha de corte. Los límites del período inicial y el umbral crítico pertenecen al panel. La [prueba del enlace](../../tests/frontend/dashboard.test.ts) incluye acentos y puntuación.
- **Lector de inventario.** El [recorrido restringido](../../tests/browser/audit-navigation.spec.ts) inicia sesión con una cuenta distinta. Busca «Archivo regional» y abre el único activo autorizado. Hay dos objetos deliberadamente invisibles, uno de la misma empresa y otro de una filial distinta. Se verifica que falten acciones de escritura y que la ruta de bitácora deniegue el acceso directo.
- **Editor de controles.** La actualización individual permite llegar a la matriz desde el menú y desde la búsqueda. Se comprueba la pérdida de ambas vías al vencer el permiso en [WorkspaceTest](../../tests/Feature/WorkspaceTest.php). Un permiso antiguo de inventario sin tipo ya no muestra un enlace sin destino.

## Revisión de las vistas

Se comprobaron los 16 destinos de la navegación del oficial, con datos sintéticos, en Chromium a 1280 × 720 y 390 × 844. Se ejercitó además el cambio de ancho con el menú abierto a 320 px. Se evaluaron los encabezados, el ancho de página, los errores JavaScript y las reglas automáticas de axe-core con etiquetas wcag2a, wcag2aa, wcag21a y wcag21aa. Las vistas de entrada pasaron la repetición tras corregir la discrepancia entre «Ver detalle» y el nombre accesible en Evidencias.

La inspección visual complementó las mediciones. El primer panel móvil ocultaba los totales bajo los filtros. Empresa quedaba comprimida junto al buscador en Riesgos y las pestañas de cumplimiento perdían visibilidad. Ahora los filtros del panel se despliegan, los selectores estrechos pasan debajo de la búsqueda y las pestañas se distribuyen en varias líneas. En el menú cerrado los enlaces dejan de ser alcanzables. Se conservan los componentes y colores del [libro de estilo](../sistema-diseno.md).

## Repetir la revisión

Con las imágenes y dependencias locales instaladas, ejecuta `sh bin/review-ux`. El comando compila la interfaz, crea un proyecto de Docker Compose temporal y carga ejemplos con el primer oficial. La base, los objetos privados y las credenciales de prueba quedan aislados. Al finalizar se elimina ese proyecto. Cada ejecución reemplaza las imágenes anteriores de `storage/framework/testing/ux-review`. Las capturas quedan fuera de Git.

Compara las carpetas de escritorio y móvil. Comprueba que se reconoce dónde empezar, que el contenido principal aparece antes de los ajustes y que la longitud de nombres y cifras no tapa las acciones. El proceso falla ante un desbordamiento horizontal de la página, un error de JavaScript, una ruta inaccesible o infracciones de las reglas automáticas seleccionadas. El primer ensayo con registros de ejemplo descubrió un desbordamiento de 67 px en Controles en móvil que la vista sin esos datos no revelaba.

Para probar también las operaciones con cuentas de distintos perfiles, ejecuta desde la raíz

```sh
docker compose run --rm -T node npm run build
docker compose up -d --wait --force-recreate test-web
docker compose run --rm -T -e WORKSPACE_A11Y=1 -e WORKSPACE_SNAPSHOTS=1 browser npm run e2e -- workspace.spec audit- --workers=3
```

Las capturas se generan en `test-results`, fuera de Git. El servidor de prueba genera cuentas y códigos de recuperación aislados. Los datos y claves de ese servidor no sirven para entrar a localhost:8080.

Los [escenarios de cumplimiento](../../tests/browser/audit-compliance.spec.ts), [personas](../../tests/browser/audit-identity.spec.ts) y [terceros](../../tests/browser/audit-risk.spec.ts) complementan esta comprobación. No se ha auditado cada combinación posible de formularios, permisos, estados y documentos. Quedan pruebas con usuarios finales, lectores de pantalla reales y otros navegadores. Los resultados automáticos no acreditan conformidad integral con WCAG.
