# Verificación de identidad y empresas

## Pruebas antes de implementar

- [Organización](../../../tests/Feature/Identity/CorporateGroupTest.php) y [formulario](../../../tests/frontend/shared-sgsi.test.ts) reprodujeron las altas y cambios con nombres coincidentes, la segunda fila corporativa y la ausencia de desactivación explícita.
- [Declaración](../../../tests/Feature/Compliance/GroupDeclarationTest.php) y [servicios](../../../tests/Feature/Compliance/GroupServiceTest.php) reprodujeron un nombre alternativo, una identidad ausente y la reutilización de declaraciones históricas.
- [Matriz](../../../tests/Feature/Compliance/LegalCompaniesTest.php), [ejemplos](../../../tests/Feature/ReviewSeederTest.php) y [cobertura](../../../tests/frontend/coverageView.test.ts) fallaron al limitar el alta a la declaración, inferir un grupo del historial o del número de sociedades y generar otra denominación en los ejemplos.
- [Mantenimiento](../../../tests/Feature/Identity/RectifyGroupCustodyTest.php) falló inicialmente por ausencia del comando. Se probaron después la cancelación de la operación y la denegación de una sesión web. [Accesos](../../../tests/frontend/rbac.test.ts) reprodujo la etiqueta ambigua de ámbito global.

## Regresiones y resultado

El primer pase amplio detectó una consulta de evidencias en el controlador y entradas de OCR pendientes en la comprobación de autorización. Se delegó el listado privado en la acción y se incluyeron las comprobaciones de lectura del archivo y propiedad de la consulta. Véase la [matriz de seguridad](../../../docs/auditoria/seguridad.md).

La ejecución final de Pest en PostgreSQL aislado pasó 344 pruebas de cumplimiento, 424 de organización, espacio de trabajo, permisos y revisión, y 400 en el resto del sistema. Vitest pasó 478 casos. Playwright pasó 24 recorridos de identidad y custodia con `SGSI_GROUP_TEST=1` y 37 de regresión en escritorio y móvil, en dos instalaciones temporales. Ambas cadenas de eventos superaron la verificación. El [recorrido de matriz](../../../tests/browser/identidad-empresas.spec.ts) comprueba la exclusión de la identidad y la conservación de excepciones al editar. Se verificaron los tipos, compilación, Pint, Larastan y enlaces del manual.

## Mantenimiento local

Se ensayaron las dos migraciones y la rectificación en una copia temporal. Con las escrituras detenidas se comprobó la restauración del respaldo antes de aplicar el cambio. Las únicas tablas anteriores que cambiaron fueron el directorio, la identidad corporativa y las dos bitácoras. Se cotejaron todos los campos de las empresas activas y la ficha archivada con la copia, además del contenido de los archivos. Las consultas de la matriz, inventario y riesgos coincidieron en sus destinos autorizados. Las fichas con referencias operativas quedan fuera de la rectificación automática.
