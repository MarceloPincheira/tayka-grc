# Revisión de cálculos, navegación y orden de tablas

Se revisaron las vistas de consulta del monolito y los recorridos automatizados definidos en el [alcance](../../GRC-alcance-funcional.md) y la [arquitectura](../../Tayka-GRC-arquitectura.md). Los criterios se conservan en [consulta tabular](../../openspec/changes/orden-y-revision/specs/consulta-tabular/spec.md) y [revisión de vistas](../../openspec/changes/orden-y-revision/specs/revision-de-vistas/spec.md).

## Hallazgos y comprobaciones

| Área | Cambio verificado | Evidencia |
| --- | --- | --- |
| Riesgos | El filtro de evaluación podía mover la página o dejar el foco en el buscador. Se reserva el alto visible del listado al reducir los resultados y se conserva la posición del selector. Las matrices mantienen sus coordenadas y colores. | [Comparación de fases](../../tests/browser/risk-phase-comparison.spec.ts) |
| Números | Se suman centésimas antes de promediar puntajes. Con 64 y 69,33 se obtiene 66,67. El avance de 199 sobre 200 se presenta como 99,5 %. El radar prioriza por la brecha sin redondear y los totales de madurez identifican las evaluaciones. | [Distribución](../../tests/frontend/distribution-matrices.test.ts), [avance](../../tests/frontend/progress.test.ts), [radar](../../tests/frontend/maturity-radar.test.ts) |
| Consulta tabular | Las columnas ordenan por los datos correspondientes, incluidos registros agrupados, columnas de gestión, responsables y valores numéricos. Las vistas de inventario conservan el orden y admiten el formato anterior. | [Orden](../../tests/frontend/table-sort.test.ts), [inventario](../../tests/browser/space.spec.ts), [RACI](../../tests/browser/workspace.spec.ts) |
| Bitácora | El servidor ordena los eventos filtrados antes de paginar. Ordenar conserva el borrador de búsqueda sin enviarlo. Los enlaces conservan el último identificador de la consulta para evitar duplicados cuando la lectura genera un nuevo evento. En páginas vacías se omite el identificador si no hay coincidencias. | [Consultas y validación](../../tests/Feature/Workspace/WorkspaceTest.php), [filtros y orden](../../tests/browser/orden-vistas.spec.ts) |
| Navegación | La búsqueda conserva el desplazamiento. Los ciclos mantienen Riesgos activo. El filtro de empresa se omite en Clientes. Las referencias documentales abren el escenario o la obligación. El panel comprueba los destinos y avisa cuando cambia la vigencia del alcance. | [Enlaces](../../tests/browser/orden-vistas.spec.ts), [destinos](../../tests/frontend/navigation.test.ts), [panel](../../tests/browser/ux-dashboard.spec.ts) |
| Revisión de dirección | Se excluyen las altas posteriores al corte cuando se conoce su fecha. Se diferencia una medición ausente de una medición con valor cero. | [Cortes](../../tests/Feature/Review/DirectionTest.php), [indicadores](../../tests/frontend/review.test.ts) |
| Excel | Al importar o revertir se respeta la verificación independiente de las correcciones antes de llegar al 100 %. Se admiten avances parciales y la reimportación sin cambios de una corrección ya verificada. | [Importación y reversión](../../tests/Feature/Exchange/ExchangeTest.php) |
| Evidencias | Los formularios de empresa y de alcance se identifican por separado. Al alternarlos se conservan el destino y la etiqueta de guardado correctos. | [Reglas de revisión](../../tests/browser/compliance.spec.ts) |
| Accesibilidad | Las celdas de riesgo anuncian los valores visibles y su significado. El radar evita el desbordamiento al reducir el ancho a 320 píxeles. En Responsabilidades se mantiene visible la cabecera enfocada al recorrerla con el teclado. | [Matrices](../../tests/browser/risk-phase-comparison.spec.ts), [radar](../../tests/browser/gap-radar.spec.ts), [teclado](../../tests/browser/workspace.spec.ts) |

## Cómo se comprobó

Las pruebas iniciales reprodujeron el salto de página al vaciar y restaurar los resultados, la falta de orden en las cabeceras, diferencias en promedios y porcentajes, errores en la paginación y el cierre sin verificar por Excel. Se volvió a ejecutar cada caso tras la corrección. La revisión general de regresión incluyó los recorridos del navegador y las pruebas de servidor, interfaz y conector.

El [recorrido de vistas](../../tests/browser/ux-review.spec.ts) comprobó los [36 destinos](../../tests/browser/ux-views.mjs) en escritorio y móvil con datos sintéticos. Se vigilaron las excepciones, los errores de consola, las respuestas HTTP fallidas, las solicitudes interrumpidas por errores y el ancho de la página. Se ejecutaron las reglas automatizadas de accesibilidad WCAG 2.0 y 2.1 de los niveles A y AA. Los recorridos adicionales revisaron los cambios de tema, los formularios, el radar y la comparación de matrices.

### Resultados locales

- Pest completó 832 casos. Después se verificaron los 19 casos del espacio de trabajo, incluido el nuevo caso de paginación vacía. El resto de esa tanda se superpone con la inicial.
- Vitest completó 392 pruebas en 64 archivos y el conector completó 15. Se comprobaron también los tipos, los estilos de PHP y la compilación. La compilación avisa que algunos paquetes superan 500 kB.
- De 288 casos generales de Playwright, 233 pasaron en la primera ejecución y los 53 que fallaron pasaron en repeticiones aisladas. En 32 fallos se agotaron los accesos sintéticos. Se aumentó la reserva del [entorno de pruebas](../../tests/BrowserFixture.php) a 304 accesos individuales.
- Los dos casos omitidos corresponden al mismo recorrido de cobertura consolidada, habilitado solo en escritorio con ejemplos. Se comprobó allí junto con la variante a 375 píxeles dentro de los nueve recorridos específicos de interfaz. Las repeticiones se hicieron por grupos durante las correcciones.

## Decisiones y límites

Los gráficos y matrices conservan los ejes y las posiciones de sus celdas. Las tablas que forman parte de documentos editados por los usuarios y las copias para imprimir conservan su contenido y orden. Los listados interactivos ofrecen orden por cabecera, incluso cuando el móvil agrupa campos dentro de una fila.

Se conservan los registros históricos sin fecha de alta para evitar excluirlos sin evidencia. El vínculo entre riesgo y control carece de fecha. La evolución completa del avance de una acción tampoco se puede deducir de las modificaciones disponibles. Para consultar el estado preservado en una fecha se requiere el [corte guardado](../revision-direccion.md).

## Alcance de seguridad

Se aplicaron los criterios de la [revisión de seguridad](seguridad.md) a los cambios de esta entrega. Para OWASP A01 y A03 se comprobaron la autorización del historial, el acceso a referencias y las listas cerradas de columnas y sentidos de orden. Las claves enviadas por el navegador se resuelven con expresiones fijas en el servidor. Las consultas conservan las políticas de acceso. Las pruebas de denegación incluyen el [impacto documental](../../tests/Feature/Compliance/ComplianceTest.php) y las [vistas personales](../../tests/Feature/Workspace/PersonalSpaceTest.php).

Para MITRE ATT&CK T1078 y CIS Controls 6, 8 y 16 se revisaron las restricciones por cuenta, la continuidad del registro de lecturas y la separación de los entornos de prueba. Las comprobaciones usan ejemplos sintéticos. Quedan fuera de esta revisión las cuentas y los datos reales, la infraestructura de producción y la validación manual con tecnologías de asistencia.
