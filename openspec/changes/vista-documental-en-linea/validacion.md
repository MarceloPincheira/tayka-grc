# Validación de lectura en línea e identidad de Tayka GRC

## Alcance

Las comprobaciones se ejecutan en contenedores locales. Pest usa una base exclusiva de pruebas. Playwright usa servicios aislados con datos ficticios. Se conserva el archivo original y se solicita el contenido solo al abrir la versión. No hay migraciones.

## Evidencia de comportamiento

- Las pruebas iniciales reprodujeron el uso de la descarga para leer, la ausencia de la ruta de vista y de sus indicadores y la falta de un acceso directo en el listado. La prueba de identidad detectó nombres incompletos en la interfaz y las guías, y luego en las especificaciones.
- [Pruebas de la biblioteca](../../../tests/Feature/Compliance/DocumentLibraryTest.php) y [de solicitudes de evidencia](../../../tests/Feature/Compliance/ComplianceTest.php) verifican la versión exacta, el aislamiento entre usuarios, el límite de tamaño, el texto incompatible y la separación de adjuntos. Los contratos y las respuestas de terceros conservan sus permisos.
- [Pruebas del lector](../../../tests/frontend/document-text.test.ts) comprueban las respuestas tardías, el identificador y el formato recibidos, el reintento y el descarte del texto. [Identidad](../../../tests/frontend/brand.test.ts) revisa las referencias al producto en la aplicación, las guías y las especificaciones.
- [Recorridos Markdown](../../../tests/browser/ciclo-markdown.spec.ts) cubren edición, original, publicación, historial, tablas, confirmación y exportación. [Escenarios de revisión](../../../tests/browser/ux-review.spec.ts) distinguen la versión vigente del borrador de ejemplo y verifican que al cerrar la política se recupera el foco en el control de origen.

## Seguridad

Se aplicó la [matriz del proyecto](../desarrollo-completo-tayka-grc/seguridad-validacion.md) al nuevo recorrido.

| Referencia | Comprobación |
| --- | --- |
| OWASP A01, MITRE ATT&CK T1078, CIS 6 | La política del servidor exige permiso antes y después de la lectura privada. La revocación durante la operación impide obtener el contenido. |
| MITRE ATT&CK T1565, CIS 3 | Una versión con integridad alterada se bloquea. El listado omite el contenido y la vista autorizada devuelve JSON privado sin caché ni cabecera de descarga. |
| OWASP A05, CIS 16 | El lector usa nodos permitidos y texto literal. Las pruebas del navegador cubren el marcado HTML y las referencias externas. |
| OWASP A09, CIS 8 | La vista, la descarga y la confirmación dejan eventos distintos. [Alertas](../../../tests/Feature/Support/SecurityAlertsTest.php) verifica el umbral común de accesos denegados sin incluir el contenido ni el identificador del documento en el aviso. |

La disponibilidad se calcula con metadatos. La codificación se comprueba al abrir cada archivo, por lo que un texto incompatible puede ofrecer la vista y requerir finalmente una descarga. Quedan fuera de estas pruebas locales la revisión de permisos reales de cada organización y la recepción de alertas en sistemas externos.

## Resultado local

- Pest pasó 354 pruebas con 9601 aserciones. Pint y Larastan finalizaron sin errores.
- Pasaron las 141 pruebas de Vitest, la comprobación de tipos y la compilación de producción.
- Playwright pasó 140 recorridos, 84 de escritorio y 56 de móvil. En una ejecución independiente, `sh bin/review-ux` pasó los nueve casos aplicables y generó la galería con los accesos a Versiones y Visor.
- OpenSpec validó los 12 cambios en modo estricto. Se comprobó el registro de la nueva ruta en el contenedor de la aplicación.
