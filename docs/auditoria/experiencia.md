# Experiencia de uso

Consulta la [revisión de navegación y agenda](../revision-navegacion.md), los [recorridos desde el alta hasta el cierre](flujos-escritorio.md) y las capturas de las decisiones intermedias.

## Revisión de escritorio por módulo

Se priorizó el trabajo en escritorio a 1280 × 720 y 1440 × 900. El criterio fue poder reconocer la tarea principal, cotejar datos entre filas y encontrar el siguiente paso sin recorrer formularios ajenos a la consulta. Se tomó como referencia el [flujo de Excel](../../resources/js/Pages/Exchange/Index.vue) y se reutilizaron los componentes del [libro de estilo](../sistema-diseno.md). En cada vista se mantienen los permisos de la cuenta.

| Vista | Dificultad observada | Resultado y comprobación manual |
| --- | --- | --- |
| Navegación | En un portátil se perdían los últimos destinos del menú. | A 1280 × 720 comprueba que se ven desde Resumen hasta Excel con Organización desplegada. El enlace actual queda visible y la búsqueda mantiene la consulta al volver a sus resultados. |
| Resumen | Los filtros y la cobertura desplazaban los indicadores fuera de la vista. | Primero se muestran las cinco tarjetas. Selecciona Indicadores para ir a KPI, KRI y OKR. Al aplicar filtros se ve el resumen con la empresa y el período. |
| Bandeja | El estado de lectura costaba distinguirlo al recorrer mensajes. | Cambia entre Todos y Sin leer. Revisa el contador, la fecha y el estado. Abre un aviso o márcalo como leído desde la fila. |
| Inventario | Había que desplegar cada activo para comparar sus cargos. | Busca por nombre, número o cargo, filtra por empresa y compara propietario y criticidad. Abre el detalle para ver custodio, evidencias o dependencias. |
| Controles | El porcentaje de implementación podía confundirse con el resultado de la verificación. | En **Estado de controles**, selecciona **Por verificar**. Compara la implementación con las solicitudes respaldadas, el responsable y la fecha de revisión. Abre una fila con varios alcances y comprueba qué corresponde a cada empresa y servicio. |
| Ficha de control | Para solicitar o revisar evidencias había que salir de la ficha. | Abre un control con un único alcance. Recorre las pestañas con el teclado. Consulta las medidas y pruebas en **Implementación**. En **Evidencias**, crea una solicitud, comprueba que incluye el alcance de origen y revisa una entrega sin perder el filtro de la tabla. |
| Biblioteca | Los documentos y sus destinatarios se gestionaban junto a las solicitudes. | Abre las lecturas vigentes desde el menú. En Documentos, **Leer versión** abre la publicación vigente. Puedes consultar el borrador en su ficha y abrir ediciones anteriores desde el historial. |
| Evidencias | Costaba distinguir entregas urgentes, revisiones y vencimientos. | En **Seguimiento**, combina una prioridad con empresa, control, responsable, período o plazo. Desde una solicitud abre la ficha vinculada. Comprueba que **Mi trabajo** abre esa misma solicitud y que las acciones corresponden a la cuenta. Consulta las programaciones y las reglas en sus pestañas. |
| Riesgos | Era difícil comparar la exposición y pasar a la evaluación. | Ordena por propietario o por puntaje. Abre Evaluar y regresa al listado con los filtros. Recorre la matriz de simulación con las flechas. |
| Acciones | El seguimiento y el alta competían por espacio. | Ordena por responsable, plazo o avance. Usa Actualizar desde la fila. Distingue el plazo interno del compromiso externo. |
| Incidentes | Gravedad, fecha y situación quedaban dispersas. | Filtra por estado, ordena por gravedad y abre Registrar seguimiento en el incidente correspondiente. |
| Auditorías | Para comparar períodos y hallazgos había que abrir cada ficha. | Compara ambas columnas y añade un hallazgo desde la auditoría elegida. |
| Comité | Agenda, votaciones, sesiones y suplencias compartían un recorrido largo. | Cambia entre «Agenda», «Decisiones», «Sesiones y actas» y «Suplencias». Busca un asunto y despliega solo la operación en curso. |
| Terceros | Al revisar cuestionarios era difícil separar preguntas, revisión y entregas. | Comprueba que Proveedores, Clientes, Contratos e Integraciones estén junto a Debida diligencia. Compara tercero, período y estado. Filtra pendientes sin perder la respuesta en edición. Verifica la preparación y confirmación de entrega en su sección. |
| Comunicaciones | La configuración precedía a los mensajes y el registro se elegía en un desplegable largo. | Selecciona una conversación desde el buscador lateral. Cambia entre hilos compartidos, notas del oficial y canales. Los borradores se separan por registro y visibilidad en memoria mientras permanezcas en esa empresa y pantalla. |
| Excel | Sirvió de referencia para separar operaciones. | Se conserva el flujo anterior de exportación, importación de acciones, importación CIS e historial. Comprueba la empresa, la vista previa de columnas y la descarga. |
| Organización | Los formularios permanentes restaban espacio a directorio, empresas y asignaciones. | Abre el alta cuando la necesites. Comprueba Personas y cuentas, Áreas y cargos, Asignaciones y las dos vistas de Responsabilidades. Abre una vacante y verifica el cargo y la empresa antes de asignar titular. |
| Accesos | La lista vertical dificultaba comparar solicitudes. | Filtra por cuenta y estado. Contrasta permiso y vigencia por fila. Comprueba el diálogo de decisión y cancélalo con Escape. |
| Bitácora | Faltaban encabezados y era necesario copiar identificadores para relacionar eventos. | Expande una operación y filtra por autor o evento, o abre el historial por tipo e ID del objeto. |
| Perfil e ingreso | Contraseña y datos personales se editaban en la misma pantalla. | Abre Datos y foto o Seguridad. Comprueba el foco al pasar del segundo factor al código de recuperación. |
| Búsqueda | Dos registros con el mismo nombre podían parecer duplicados. | Los resultados muestran la empresa. Afina por tipo y sociedad dentro de las primeras 100 coincidencias autorizadas. |

El [recorrido de revisión](../../tests/browser/ux-review.spec.ts) usa los 36 destinos del menú del oficial con datos de ejemplo, el perfil y la búsqueda. La galería reúne 114 capturas de navegación y dos adicionales de **Biblioteca** que muestran el listado de versiones y el visor en escritorio. Las dos resoluciones de escritorio se revisan por ancho y composición. Se ejecuta axe a 1280 × 720 y, como control de regresiones, a 390 × 844. Los [casos de riesgo](../../tests/browser/risk.spec.ts), [inventario y organización](../../tests/browser/workspace.spec.ts), [perfil y avisos](../../tests/browser/personal.spec.ts) y [entregas](../../tests/browser/audit-delivery.spec.ts) comprueban operaciones adicionales. La [matriz de seguridad](seguridad.md) registra el alcance de las denegaciones.

## Recorridos por perfil

- **Oficial.** Abre Resumen y pulsa Tab para llegar a «Saltar al contenido». En móvil abre el menú, recorre sus opciones con Tab, pulsa Escape y comprueba que el foco vuelve al botón. Entra a Bandeja con el teclado. El contenido recibe el foco tras la navegación. La sección activa se anuncia en el menú.
- **Dirección.** El panel muestra los indicadores antes de desplegar los filtros. «Filtros del panel» muestra los valores aplicados. Al abrir el detalle de cobertura se conservan país, empresa, alcance y fecha de corte. Los límites del período inicial y el umbral crítico pertenecen al panel. La [prueba del enlace](../../tests/frontend/dashboard.test.ts) incluye acentos y puntuación.
- **Lector de inventario.** El [recorrido restringido](../../tests/browser/audit-navigation.spec.ts) inicia sesión con una cuenta distinta. Busca «Archivo regional» y abre el único activo autorizado. Hay dos objetos deliberadamente invisibles, uno de la misma empresa y otro de una filial distinta. Se verifica que falten acciones de escritura y que la ruta de bitácora deniegue el acceso directo.
- **Editor de controles.** La actualización individual permite llegar a la matriz desde el menú y desde la búsqueda. Se comprueba la pérdida de ambas vías al vencer el permiso en [WorkspaceTest](../../tests/Feature/Workspace/WorkspaceTest.php). Un permiso antiguo de inventario sin tipo ya no muestra un enlace sin destino.

## Antecedentes de la revisión de accesibilidad

Se comprobaron los 16 destinos de la navegación del oficial, con datos sintéticos, en Chromium a 1280 × 720 y 390 × 844. Se ejercitó además el cambio de ancho con el menú abierto a 320 px. Se evaluaron los encabezados, el ancho de página, los errores JavaScript y las reglas automáticas de axe-core con etiquetas wcag2a, wcag2aa, wcag21a y wcag21aa. Las vistas de entrada pasaron la repetición tras corregir la discrepancia entre «Ver detalle» y el nombre accesible en Evidencias.

La inspección visual complementó las mediciones. El primer panel móvil ocultaba los totales bajo los filtros. Empresa quedaba comprimida junto al buscador en Riesgos y las pestañas de cumplimiento perdían visibilidad. Ahora los filtros del panel se despliegan, los selectores estrechos pasan debajo de la búsqueda y las pestañas se distribuyen en varias líneas. En el menú cerrado los enlaces dejan de ser alcanzables. Se conservan los componentes y colores del [libro de estilo](../sistema-diseno.md).

## Repetir la revisión

Con las imágenes y dependencias locales instaladas, ejecuta `sh bin/review-ux`. El comando compila la interfaz, crea un proyecto de Docker Compose temporal y carga ejemplos con el primer oficial. La base, los objetos privados y las credenciales de prueba quedan aislados. Al finalizar se elimina ese proyecto. Cada ejecución reemplaza las imágenes anteriores de `storage/framework/testing/ux-review`. Las capturas quedan fuera de Git.

Abre `storage/framework/testing/ux-review/index.html` en el navegador. Cada vista tiene enlaces a las dos capturas de escritorio y a la de móvil. Comprueba que se reconoce dónde empezar, que el contenido principal aparece antes de los ajustes y que la longitud de nombres y cifras no tapa las acciones. El proceso falla ante un desbordamiento horizontal de la página, un error de JavaScript, una ruta inaccesible o infracciones de las reglas automáticas seleccionadas. Una compilación intermedia mostró un desbordamiento de 67 px en Controles en móvil. Otra prueba con muchas sociedades detectó que las etiquetas ocultas de las celdas ampliaban la página. Se contuvo el texto dentro de cada botón y se repitieron ambos recorridos.

Para probar las operaciones con cuentas de distintos perfiles, ejecuta estos comandos desde la raíz. Este recorrido comparte un servidor de prueba y usa un solo trabajador. La [suite completa de navegador](../../bin/verify-browser) reparte las pruebas entre tres entornos aislados.

```sh
docker compose run --rm -T node node --run build
docker compose up -d --wait --force-recreate test-web
docker compose run --rm -T -e WORKSPACE_A11Y=1 -e WORKSPACE_SNAPSHOTS=1 browser node --run e2e -- workspace.spec audit- --workers=1
```

Las capturas se generan en `test-results`, fuera de Git. El servidor de prueba genera cuentas y códigos de recuperación aislados. Los datos y claves de ese servidor no sirven para entrar a localhost:8080.

Los [escenarios de cumplimiento](../../tests/browser/audit-compliance.spec.ts), [personas](../../tests/browser/audit-identity.spec.ts) y [terceros](../../tests/browser/audit-risk.spec.ts) complementan esta comprobación. No se ha auditado cada combinación posible de formularios, permisos, estados y documentos. Quedan pruebas con usuarios finales, lectores de pantalla reales y otros navegadores. Los resultados automáticos no acreditan conformidad integral con WCAG.
