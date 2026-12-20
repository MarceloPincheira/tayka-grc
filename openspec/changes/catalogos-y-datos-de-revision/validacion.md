# Comprobaciones de los catálogos y la carga local

## Catálogos

- [Pruebas del catálogo](../../../tests/Feature/Identity/OrganizationCatalogTest.php) cubren los permisos del oficial, los campos públicos, la revisión simultánea, nombres repetidos y la conservación de relaciones e historial.
- [Importación](../../../tests/Feature/Exchange/ExchangeTest.php) comprueba que una vista previa deja de ser válida si el nombre vuelve a usarse para otro cargo.
- [Prueba del navegador](../../../tests/browser/organization-catalogs.spec.ts) cubre la creación desde Asignaciones, la selección automática, la edición, la búsqueda en la descripción y la recarga de la página en escritorio y móvil.

## Carga de ejemplos

Los trece modelos Eloquent se cubren con los siguientes datos. El resto de los registros de negocio se vincula mediante las claves generadas en la misma transacción.

| Capacidad | Modelos | Resultado de la primera carga |
| --- | --- | --- |
| Organización | User, CatalogEntry, Position | Cuatro fichas, tres cuentas, cuatro cargos y ocho asignaciones. La validación original incluía cuatro turnos, retirados del alcance y de las nuevas cargas. |
| Cumplimiento | Control, GroupDeclaration, GroupDeclarationCompany, EvidenceSchedule | Cinco controles propios, diez decisiones, dos sociedades de ejemplo y cuatro solicitudes. La primera declaración solo se crea si el historial está vacío |
| Riesgos y comité | Risk, Topic | Tres riesgos, ocho evaluaciones y tres asuntos |
| Terceros | Questionnaire, Answer | Tres cuestionarios con respuestas vinculadas y una entrega preparada |
| Excel | Batch | Un lote de dos filas pendiente de aplicación |

[Integridad](../../../tests/Feature/ReviewSeederTest.php) verifica la doble ejecución, una instalación con historial anterior, la reversión tras un fallo tardío y los entornos excluidos. [Descargas](../../../tests/Feature/ReviewDownloadsTest.php) comprueba autorizaciones, el contenido del ZIP y la vista previa de Excel.

En una instalación de prueba separada se recorrieron 20 vistas por tamaño de pantalla, con referencias ISO sintéticas y un oficial de pruebas. No se observaron errores JavaScript ni desbordes horizontales. En la instalación local se comprobó que repetir la carga conservó los registros anteriores, la pertenencia a roles y las referencias ISO. Se recuperaron las 13 versiones documentales y el ZIP de terceros desde el disco privado y se verificaron sus huellas. No se solicitó ni se registró una certificación.

La [guía local](../../../docs/datos-revision.md) detalla los efectos sobre el historial y los indicadores. La [matriz de seguridad](../../../docs/auditoria/seguridad.md) recoge las pruebas y límites de la revisión.
