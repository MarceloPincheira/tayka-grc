# Verificación de la revisión funcional

Los escenarios usan empresas, usuarios y expedientes de prueba en PostgreSQL aislado. Los recorridos de navegador utilizan almacenamiento de prueba y credenciales de un solo uso. La base de desarrollo queda fuera de la revisión.

## Cobertura de los diez hallazgos

| Caso | Resultado esperado | Evidencia reproducible |
| --- | --- | --- |
| 1. Corte del panel | El plazo que coincide con Hasta sigue en fecha. Se excluyen las altas posteriores. La pantalla distingue el avance actual. | [Consulta del panel](../../../tests/Feature/Workspace/WorkspaceTest.php) y [tarjetas](../../../tests/browser/contexto-panel.spec.ts) |
| 2. Revisión de una versión | Escape, aspa, fondo y cambio de versión protegen el comentario y la decisión. Cancelar conserva el contenido y guardar libera el cierre. | [Revisión documental](../../../tests/browser/ciclo-cumplimiento.spec.ts) |
| 3. Origen del indicador | La medición automática conserva su valor y permite consultar el recuento vigente del período. La lectura tiene el mismo número en la fuente y en Biblioteca. | [Fuentes, paginación y permisos](../../../tests/Feature/Workspace/MeasurementSourceTest.php) y [medición sin registros](../../../tests/browser/automatic-indicator.spec.ts) |
| 4. Contexto | Ver matriz conserva la empresa explícita o derivada del alcance y el método. El listado conserva el orden al volver de una ficha o limpiar una búsqueda vacía. | [Panel y lista](../../../tests/browser/contexto-panel.spec.ts) y [ficha](../../../tests/browser/risk.spec.ts) |
| 5. Comparación | Las tres columnas de puntaje ordenan por fracción del máximo de cada evaluación. El puntaje original sigue visible. | [Orden ascendente y descendente](../../../tests/browser/contexto-panel.spec.ts) |
| 6. Matriz de cinco niveles | Caben las cinco columnas con sus etiquetas y ejes en 320, 390, 1280 y 1366 píxeles. El nombre accesible contiene el texto visible. | [Medidas de las celdas](../../../tests/browser/risk-phase-comparison.spec.ts) y [revisión de accesibilidad](../../../tests/browser/ux-review.spec.ts) |
| 7. Búsqueda global | El código exacto precede a las coincidencias parciales. Se mantienen los permisos de registro y empresa. | [Búsqueda de controles](../../../tests/Feature/Compliance/ComplianceTest.php) |
| 8. Matriz de cien niveles | En Riesgos los ejes ocupados se comparten y se recorren en tramos de diez. Cada fase dibuja como máximo cien celdas de datos a la vez. | [Agrupamiento](../../../tests/frontend/distribution-matrices.test.ts) y [recorrido por tramos](../../../tests/browser/risk-phase-comparison.spec.ts) |
| 9. Primer ingreso | El oficial ve el acceso a Organización y se omite la acción de revisar brechas sin empresas. | [Instalación y primer acceso](../../../tests/Feature/Identity/AuthenticationTest.php) e [interfaz sin registros](../../../tests/browser/contexto-panel.spec.ts) |
| 10. Lenguaje | Los estados se leen en castellano y las cantidades de un elemento usan el singular. Las unidades de entrada libre conservan su escritura. | [Tarjetas](../../../tests/browser/contexto-panel.spec.ts) y [unidades de medición](../../../tests/frontend/indicator-value.test.ts) |

## Comprobaciones y límites

Las pruebas iniciales reprodujeron vencimientos calculados con el día de consulta, pérdida del comentario, ausencia del detalle de medición, pérdida de empresa y orden, prioridad por valor absoluto, desbordamiento, búsqueda incompleta, diez mil celdas por fase, acceso sin destino y textos en plural para una unidad. La comprobación adicional de accesibilidad detectó etiquetas ocultas en móvil. Las pruebas de primer ingreso tras la instalación y de revocación documental amplían la cobertura de regresión.

El corte histórico compara los plazos registrados con la fecha elegida. Los estados actuales y el avance disponible pueden haber cambiado. Ver origen vuelve a consultar los registros autorizados del período y avisa cuando el total difiere. La aplicación conserva la cifra guardada, sin reconstruir una copia histórica de cada integrante del recuento.

## Revisión defensiva local

Se aplica la [matriz de seguridad del proyecto](../../../docs/auditoria/seguridad.md) a los flujos modificados.

- **OWASP A01, MITRE ATT&CK T1078 y CIS 6 y 16.** Se comprueban el permiso de ver el panel, la empresa de la medición y el permiso de la fuente en cada consulta. Se ensayan permisos individuales, vencidos y de otra empresa. La búsqueda filtra por autorización antes de paginar.
- **OWASP A08 y A09, MITRE ATT&CK T1565 y CIS 8 y 16.** La consulta toma las fechas de la medición persistida, conserva el valor y limita las columnas públicas. El servidor registra la lectura del origen en bitácora y evita almacenar en caché la respuesta de detalle.

El alcance es local. Quedan fuera la carga con volúmenes de producción, la revisión de permisos de una instalación específica y la validación con tecnologías de asistencia físicas.

## Ejecución local

- Pest completó 840 pruebas con 20.331 aserciones. La comprobación del primer ingreso incluye la instalación y la activación del oficial sin empresas.
- TypeScript, 394 pruebas de Vitest, 15 pruebas del conector y la compilación de producción pasaron. Vite conserva la advertencia de tamaño de los paquetes de aplicación y del editor visual.
- La revisión de 36 vistas en escritorio y móvil validó carga, errores de consola, desbordamiento y accesibilidad automática. Los nueve recorridos adicionales con datos sintéticos cubrieron alcance de grupo, panel, brechas, ciclos, matrices y métodos de evaluación.
- La comprobación de formato revisó 695 archivos PHP. La prueba de recuperación verificó el respaldo y la restauración en una instalación efímera.
- Playwright completó 296 pruebas generales sin fallos. Las dos omisiones corresponden al mismo caso de cobertura de grupo, reservado para el recorrido de escritorio con datos de ejemplo. Ese recorrido pasó en su entorno específico.
