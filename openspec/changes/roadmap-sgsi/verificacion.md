# Verificación del roadmap de Tayka GRC

La primera sección recoge las pruebas iniciales de [trabajo diario](../../../docs/trabajo-diario.md). La [entrega integrada](#entrega-de-las-fases-1-a-7) cubre las siete fases y enlaza las pruebas con los [criterios de OpenSpec](tasks.md). Las pruebas usan datos sintéticos en entornos locales aislados.

## Pruebas de comportamiento

| Tareas | Fallo comprobado antes de implementar | Evidencia para repetir |
| --- | --- | --- |
| 1.1 y 1.3 | Faltaba el destino de Mi trabajo. La ruta devolvía 404 y el navegador no encontraba el acceso. En una segunda iteración se detectó que la revisión heredaba el plazo de entrega, se mostraba una solicitud de empresa incoherente y el enlace de aprobación reabría la ficha al recargar. | [Permisos, plazos y resolución](../../../tests/Feature/Compliance/ComplianceTest.php), [fechas civiles](../../../tests/frontend/work-calendar.test.ts), [calendario](../../../tests/browser/my-work.spec.ts) y [aprobación y lectura](../../../tests/browser/compliance.spec.ts). |
| 1.4 | El servidor ignoraba los filtros y devolvía las primeras cien coincidencias. El atajo de búsqueda no estaba disponible. | [Consultas y revocación entre páginas](../../../tests/Feature/Workspace/SearchTest.php), [atajo](../../../tests/frontend/search.test.ts) y [filtros al recargar](../../../tests/browser/search.spec.ts). |
| 1.9 y 1.14 | Al filtrar un lote con ocho aprobadas de diez, el avance quedaba en cero de dos. La ficha carecía de posición y de recorrido por la selección. | [Agrupación](../../../tests/frontend/evidence-review.test.ts), [recorrido por una proyección sintética](../../../tests/browser/evidence-review.spec.ts) y [cambio de estado con filtros activos](../../../tests/browser/compliance.spec.ts). |
| 1.15 | Faltaba la lista de solicitudes por decisión y la ficha ofrecía crear otra antes de presentar las existentes. | [Permisos por decisión y número de consultas](../../../tests/Feature/Compliance/ComplianceTest.php), [prioridad de acciones](../../../tests/frontend/control-actions.test.ts) y [ficha de control](../../../tests/browser/control-panel.spec.ts). |
| 1.16 | El riesgo indicaba verificación pendiente sin identificar los controles visibles que la explicaban. | [Brechas reales y permisos en servidor](../../../tests/Feature/Risk/RiskTest.php), [destinos](../../../tests/frontend/risk.test.ts) y [presentación de una proyección parcial simulada](../../../tests/browser/risk.spec.ts). |

La primera ejecución del calendario en Vitest falló al importar un archivo aún inexistente. Las comprobaciones de límites de mes, semana y pendientes sin plazo son pruebas unitarias de la solución. El fallo de navegación se reprodujo con Playwright. Las suites completas, el análisis de tipos, el formato, la compilación y Larastan son controles de regresión posteriores.

## Seguridad y límites

Se mantiene la [matriz de seguridad del proyecto](../../../docs/auditoria/seguridad.md). Para OWASP A01, MITRE ATT&CK T1078 y CIS Controls 6 se comprueba el alcance efectivo de una cuenta válida por empresa, registro, cargo y vigencia. Las pruebas cubren la caducidad de una asignación, la revocación entre páginas, la separación de quien solicita una prórroga y quien decide, y la ocultación de controles restringidos. Los recuentos de lotes se basan en la proyección autorizada.

La bitácora de consultas registra longitud, página y cantidad de coincidencias del buscador. En Mi trabajo registra la cantidad de pendientes. El contenido de las consultas y los títulos quedan fuera de esas entradas. Las decisiones y descargas siguen a cargo del módulo de origen.

Quedan pendientes la medición con los volúmenes de cada instalación y la revisión de la retención de su bitácora. Los casos automatizados usan información sintética y no certifican una instalación externa.

## Regresión de la primera entrega local

En contenedores con datos de prueba aislados pasaron 553 pruebas de Pest con 14 470 aserciones y 242 de Vitest. Playwright completó 199 pruebas con la revisión de accesibilidad habilitada. Omitió las dos variantes de cobertura que requieren el entorno de ejemplos de escritorio y una comprobación de escritorio que se excluye en móvil. En el entorno de ejemplos pasaron los cuatro recorridos ejecutados, incluida la consulta de cobertura consolidada por sociedad.

Larastan de nivel 6, Pint, la comprobación de tipos y la compilación terminaron correctamente. Vite informó que el paquete de edición visual de Markdown ocupa 516,20 kB minificado y supera el umbral de advertencia de 500 kB.

## Entrega de las fases 1 a 7

Los criterios se definieron en [las especificaciones por capacidad](specs/) antes de escribir las pruebas de implementación. Esta tabla distingue los fallos observados durante los ciclos TDD de la regresión de integración posterior. La fase 8 está fuera del cambio.

| Fase | Comportamiento que faltaba al ejecutar las pruebas | Evidencia reproducible |
| --- | --- | --- |
| 1. Trabajo diario | La perspectiva única ocultaba las entregas. Faltaban la recuperación de vistas y borradores, el historial de evaluaciones y el tratamiento de cambios concurrentes en lotes. | [Espacio personal](../../../tests/Feature/Workspace/PersonalSpaceTest.php), [historial](../../../tests/Feature/Workspace/HistoryTest.php), [perfiles](../../../tests/browser/audit-navigation.spec.ts), [preferencias](../../../tests/frontend/space.test.ts) y [guía de uso](../../../docs/trabajo-diario.md) |
| 2. MCP local | Faltaban las rutas de autorización, el transporte y el manifiesto. Se reprodujeron la aceptación de un cargo sin respaldo y la invalidación incompleta de una propuesta al cambiar sus fuentes. | [Autorización y propuestas](../../../tests/Feature/Assistance/LocalTest.php), [transporte e instalación](../../../tests/connector/local.test.mjs) y [guía del conector](../../../docs/asistencia-local.md) |
| 3. Incorporación | La primera simulación confundía coincidencias débiles, omitía conflictos de identificación corporativa y podía atribuir columnas documentales por posición. | [Lotes, OCR, conflictos y reversión](../../../tests/Feature/Assistance/ImportTest.php), [recorrido sin IA](../../../tests/browser/assistance.spec.ts) |
| 4. Revisión documental | Faltaba preservar el borrador y los votos por versión. La prueba con ancho de móvil reveló desbordamiento. | [Originales y revisiones](../../../tests/Feature/Review/DocumentReviewTest.php), [recuperación en navegador](../../../tests/browser/review.spec.ts) |
| 5. Relaciones y eficacia | Se reprodujeron relaciones ajenas a la sociedad, cierres sin verificación, omisión de la prueba de origen, retirada incompleta de acceso y colisión entre avisos de plazo y de pérdida de respaldo. | [Controles](../../../tests/Feature/Compliance/ControlMeasuresTest.php), [riesgos](../../../tests/Feature/Risk/RiskTest.php), [concesiones](../../../tests/Feature/Workspace/PersonalSpaceTest.php), [rutas del mapa](../../../tests/frontend/relationships.test.ts) y [flujo de revisión](../../../docs/relaciones-eficacia.md) |
| 6. Auditoría y dirección | El diagnóstico omitía pruebas no conformes. La conservación de cifras, la integridad de respaldos y las restricciones al comparar períodos se comprobaron aparte. | [Expedientes e informes](../../../tests/Feature/Review/DirectionTest.php) y [guía](../../../docs/revision-direccion.md) |
| 7. Continuidad, capacitación, cambios y privacidad | Los primeros casos no tenían rutas ni autorización por sociedad. Se extendieron los casos al aislamiento de adjuntos, las aprobaciones por versión y las solicitudes de privacidad. | [Aceptación y denegaciones](../../../tests/Feature/Extension/ExtensionTest.php), [recorrido integrado](../../../tests/browser/extension.spec.ts) y [uso de los cuatro módulos](../../../docs/ampliaciones.md) |

### Comprobaciones de seguridad y decisiones operativas

- **Identidad y alcance.** Para OWASP A01 y A07, MITRE ATT&CK T1078 y CIS 5 y 6, las pruebas comprueban que el titular procede de la sesión, que los filtros respetan los permisos, que se excluyen relaciones restringidas y que se repite la autorización al recuperar propuestas, referencias, expedientes y archivos. Una campaña exige comprobar la concesión efectiva después de ejecutar la decisión.
- **Archivos y datos.** Para OWASP A04 y A05 de 2025, MITRE ATT&CK T1566.001 y CIS 3 y 16 se ejercitan las listas de tipos, los límites de archivo y descompresión, el tratamiento de fórmulas y la separación entre fuente y propuesta. Los textos de origen son datos. El OCR en español se ejecuta en el contenedor y requiere cotejo humano.
- **Registro y revisión.** Para OWASP A09 y CIS 8 se comprueba la separación de autorizaciones y la omisión de secretos en la bitácora del conector. Las revisiones de eficacia, excepciones y cuentas conservan el motivo de la actuación. Las pruebas funcionales cubren los controles descritos, sin certificar la seguridad de un despliegue.
- **Conector.** Las pruebas de transporte, paquete y autorización se ejecutan con contenido sintético. Quedan como validaciones de entorno la instalación interactiva en los clientes comerciales, los llaveros de cada plataforma y la firma de distribución. Ningún recorrido automático requiere enviar información del SGSI a un modelo externo.

### Regresión integrada

La suite de servidor se ejecuta en una base de pruebas y con almacenamiento temporal propio. Varias ejecuciones de Pest que comparten el mismo disco de pruebas pueden borrar los ficheros simulados de la otra ejecución aunque usen bases distintas. El siguiente comando aísla ambos recursos respecto de los demás procesos del proyecto.

```sh
docker compose run --rm --no-deps -v /app/storage/framework/testing -T -e DB_DATABASE=tayka_test web vendor/bin/pest --colors=never
```

Las comprobaciones de navegador posteriores incluyen recuperar un borrador, revisar una reasignación antes de confirmarla, volver a un favorito y recorrer el menú ampliado por teclado. El navegador de pruebas trabaja con PostgreSQL separado. Las pruebas de recuperación usan datos sintéticos en un proyecto Docker desechable.

### Resultado local de las fases 1 a 7

Las 89 tareas reúnen 195 escenarios en 15 capacidades. Los escenarios de OpenSpec describen comportamientos. Cada suite puede comprobar varios de ellos en una misma prueba.

| Comprobación | Resultado |
| --- | --- |
| Pest | 647 pruebas y 16 546 aserciones en la última ejecución completa. |
| `just frontend-test` | TypeScript, 254 pruebas de Vitest en 41 archivos y 3 del conector local en Node. |
| Larastan y Pint | Nivel 6 sin errores y 638 archivos conformes. |
| Playwright | 214 casos distintos superados entre la suite general y las repeticiones selectivas. Se repitieron los ocho fallos iniciales, se añadió la recuperación de activos en ambos dispositivos y se amplió a móvil el recorrido en modo oscuro. La cobertura del grupo con datos de ejemplo se ejecuta en la revisión visual de escritorio. |
| `sh bin/review-ux` | 5 recorridos de interfaz y 8 de matrices con ejemplos. El guion omite tres variantes móviles exclusivas de escritorio. La galería se genera en `storage/framework/testing/ux-review/index.html`. |
| `sh bin/verify-recovery` | Dos versiones y un aviso verificados en la base original de prueba y en la restaurada. |
| Instalador de Claude Code | `node connector/install.mjs http://localhost:8080 --check` reconoció el servidor local. No se registraron clientes ni se usaron cuentas personales. |

Con Organización desplegada a 1280 × 720 solo se veía parte del último enlace. La prueba falló al exigir que apareciera completo. Tras ajustar el espaciado según la altura disponible, se repitieron la revisión visual y once recorridos de navegación, teclado y contraste. Las comprobaciones abarcan 35 destinos y el tema oscuro a 360 píxeles de ancho.

La compilación terminó con un aviso de tamaño para el editor visual de Markdown (unos 512 kB minificados). La instalación interactiva en Claude Code y Claude Desktop, sus llaveros y el rendimiento con volúmenes de producción quedan fuera de esta verificación local.
