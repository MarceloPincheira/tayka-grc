# Verificación de navegación y experiencia de uso

La [guía de revisión](../../../docs/revision-navegacion.md) recoge los recorridos que se pueden repetir a mano. Se trabajó sobre una rama independiente después de la entrega de Capacitación. La verificación usa datos sintéticos y almacenamientos de prueba. Las capturas, descargas, credenciales y resultados de ejecución quedan fuera del repositorio.

## Grupos independientes del menú lateral

En escritorio y móvil, [el recorrido de navegación](../../../tests/browser/audit-navigation.spec.ts) reprodujo el cierre de Activos y riesgos al abrir Organización. Tras la corrección, los dos se mantienen disponibles al cambiar de página, volver a Resumen y recargar. El usuario puede cerrar cada grupo con el teclado o el puntero. El grupo de la página de destino se abre al entrar.

Pasaron 13 recorridos de Playwright de navegación, 395 pruebas de Vitest, la comprobación de tipos y la compilación. Con un grupo abierto se comprobó el encaje del menú y con varios se verificó el acceso por teclado hasta el último enlace. También se probó el uso sin almacenamiento de sesión.

Para OWASP A01, MITRE ATT&CK T1078 y CIS Controls 5 y 6, la comprobación local incluyó alternar cuentas en la misma pestaña, descartar grupos no autorizados y verificar la denegación de Bitácora por URL. Pasaron las 11 pruebas de [permisos de inventario](../../../tests/Feature/Workspace/InventoryAccessTest.php). La selección guardada solo contiene etiquetas y cada destino mantiene su control de permisos. Queda fuera la validación de perfiles de producción.

## Fallos reproducidos antes de la corrección

- Vitest reprodujo 12 fallos iniciales de navegación. Otros ciclos aislaron el contexto de empresa, las pestañas del mapa y los filtros por título y tipo de tarea. Pest reprodujo omisiones en la agenda, destinos de revisión documental, acceso a una cuenta y enlaces de hallazgos.
- Playwright reprodujo fallos en la búsqueda con teclado y el encaje de campos. A 320 px se observó un exceso de ancho de 37 px en el panel y etiquetas recortadas. Se probaron tanto la carga directa como el cambio de tamaño.
- Con Organización desplegada, en 1280 × 720 quedaba visible el 73 % del último enlace. La prueba de galería exige que se vean el primer destino, el actual, el último y el acceso al perfil en las dos resoluciones de escritorio.
- En el teléfono, la flecha de un pendiente saltaba a una línea aparte y quedaba a 300 px del borde derecho. La prueba verifica que permanezca a 16 px o menos de ese borde.
- En [Organización](../pulido-organizacion/tasks.md), [Riesgos y terceros](../pulido-riesgos-terceros/design.md), [Cumplimiento](../pulido-cumplimiento/design.md) y [Asistencia local](../destinos-fragmentos/design.md) se registran los ciclos por área.

## Regresiones y comprobación integrada

El caso de quien gestiona una versión individual ya pasaba en el servidor. Se conservó como regresión. Las comprobaciones añadidas después de una corrección se consideran regresiones. La comprobación de teclado incluye las flechas, Enter, Escape, los cuadros de diálogo y el foco del buscador.

La primera ejecución integrada detectó un problema al guardar borradores de cuestionarios. La lista podía desmontar el editor antes de que terminara el guardado. Se corrigió esa transición. También se actualizaron las pruebas que dependían del orden de los parámetros de consulta o del número anterior de destinos. Los nueve casos seleccionados para la repetición pasaron antes de ejecutar de nuevo la batería completa.

### Resultados en los contenedores de desarrollo

| Ejecución | Resultado |
| --- | --- |
| `just test` | 774 pruebas Pest y 18 733 aserciones. Tras corregir los tipos detectados por Larastan en dos pruebas, se repitieron los dos archivos con 46 casos y 1 343 aserciones aprobados. |
| `just frontend-test` | Tipos comprobados, 340 pruebas Vitest en 56 archivos y 15 pruebas del conector local |
| `just browser-test` | 237 pruebas aprobadas, dos omisiones configuradas para el caso consolidado de grupo que requiere datos de ejemplo y escritorio |
| `sh bin/review-ux` | Cinco casos de galería y ocho de paneles, matrices y cobertura de grupo aprobados. Tres pruebas exclusivas de escritorio se omiten en móvil. El índice reúne 116 capturas válidas. Son 38 vistas en tres resoluciones y dos detalles adicionales de Biblioteca. |
| `just format-check` | Pint aprobó 670 archivos tras alinear un comentario de tipos en la prueba de Asistencia local. |

La batería general se ejecutó antes de los últimos dos ajustes de presentación del menú y de la flecha de la agenda. La galería completa y el análisis de tipos se repitieron con ambos cambios. En la última compilación pasaron 19 pruebas de navegador con las comprobaciones adicionales de accesibilidad activas. Incluyen navegación y agenda, capacitación, Excel, catálogo, inventario y dos verificaciones exploratorias de Bitácora. Vite completó la compilación con el aviso de tamaño de paquetes para la aplicación y el editor de Markdown.

Como comprobación exploratoria adicional en Chromium, se visitaron 49 destinos y variantes en escritorio oscuro y móvil claro con el perfil de oficial. Las 98 cargas devolvieron HTTP 200, con encabezado, sin errores de ejecución, sin desbordamiento horizontal de página y sin infracciones detectadas por axe para las reglas WCAG 2.0 y 2.1 A y AA seleccionadas. Se comprobó el ancho después de reducir la ventana a 320 px y la accesibilidad a 390 px en el teléfono. El perfil incluye una etiqueta oculta visualmente para elegir la foto. La búsqueda se identifica en la cabecera y carece de una fila propia en el menú.

Se hicieron 244 visitas adicionales en cuatro perfiles de prueba. Se abrieron los elementos de menú disponibles para cada uno y una selección de resultados de búsqueda y enlaces de perfil, tanto en móvil como en escritorio. En una visita la sonda de 350 ms no detectó la marca de ubicación en Bitácora. Se repitió la transición Bitácora → Excel → Bitácora en ambas resoluciones y se confirmó que el enlace correcto quedaba visible y marcado en cada paso.

## Alcance de seguridad

| Referencia de revisión | Evidencia en esta rama |
| --- | --- |
| OWASP A01, MITRE ATT&CK T1078, CIS 3 y 6 | `TrainingProgramTest`, `DocumentLibraryTest`, `OrganizationTest` y `LocalTest` cubren titularidad, vigencia, permisos por recurso y retirada parcial de acceso. El buscador usa los destinos visibles para el actor. Cada consulta conserva su autorización en el servidor. |
| OWASP A04 y A08, MITRE ATT&CK T1565.001, CIS 16 | `ExtensionTest`, `QuestionnaireTest` y `RiskTest` cubren regresos a registros, entregas e identidad del hallazgo. Se descarta un origen ajeno al reconstruir la página de regreso. Las pruebas de la interfaz comprueban enlaces obsoletos y filtros que excluyen el registro elegido. |
| OWASP A09 y CIS 8 | La navegación separa abrir el aviso de completar la acción. `OrganizationTest` comprueba el destino de revisión, el registro explícito y la posterior desaparición de la acción. La revisión se limita al flujo funcional. |

## Decisiones y límites

- La agenda y la bandeja tienen funciones distintas. La agenda reúne tareas propias abiertas. Leer una notificación deja la tarea pendiente hasta resolverla.
- La cabecera ofrece hasta cinco accesos y conserva la búsqueda completa. Las sugerencias se calculan localmente. En el mapa se conservan la empresa, la pestaña y el origen en la URL. El texto del filtro se mantiene local.
- Un enlace a Asistencia local prepara la revisión del origen. La persona todavía debe elegir una conexión compatible y autorizar el intercambio. La prueba no envía datos a proveedores externos.
- Quedan fuera del alcance los equipos físicos, lectores de pantalla reales, Safari y Firefox, una revocación concurrente durante la descarga y una auditoría operativa de alertas y retención de registros. Los controles citados delimitan la evidencia de esta revisión funcional. Una evaluación de cumplimiento integral requiere más comprobaciones.
