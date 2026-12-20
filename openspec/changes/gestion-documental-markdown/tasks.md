## 1. Versión y edición

- [x] 1.1 Conservar versiones privadas con origen, detectar duplicados y conflictos y probar la autorización.
- [x] 1.2 Incorporar edición, importación Markdown, comparación y vista previa sin contenido activo.
- [x] 1.3 Mostrar ficha, vigencia, historial y evaluaciones vinculadas respetando permisos.

## 2. Publicación y lectura

- [x] 2.1 Diferenciar difusión interna de la confirmación y verificar el ciclo de políticas y anexos.
- [x] 2.2 Exportar DOCX y PDF con identificación de versión, permisos, integridad y registro.
- [x] 2.3 Verificar los recorridos de escritorio, los permisos, la presentación de las copias y documentar el uso.

## 3. Edición visual y tablas

- [x] 3.1 Especificar y probar edición visual inicial, formato, comparación y conservación del contenido.
- [x] 3.2 Verificar creación y pegado de tablas, edición de celdas y recuperación al abrir otra versión.
- [x] 3.3 Probar exportación de tablas nativas y límites sin truncamiento. Comprobar que el código de diagramas permanezca inerte.
- [x] 3.4 Impedir transiciones de una edición de trabajo sustituida y comprobar que una publicación ya vigente sigue disponible.
- [x] 3.5 Mantener el control de concurrencia al cambiar del editor al adjunto y probar los conflictos antes y durante la carga.
- [x] 3.6 Comprobar el acceso directo, el destino activo y la visibilidad del menú en escritorio con la biblioteca.
- [x] 3.7 Probar el límite de consultas para pendientes de lectura y la equivalencia con las comprobaciones individuales.

## Comprobaciones

- [Guía de uso](../../../docs/gestion-documental.md) y [pruebas por criterio](../../../docs/auditoria/cumplimiento.md#biblioteca-y-versión-de-referencia).
- [Permisos, integridad y límites de la verificación](../../../docs/auditoria/seguridad.md#biblioteca-documental).
- [Recorridos de escritorio](../../../docs/auditoria/flujos-escritorio.md) y [pruebas de exportación](../../../tests/Unit/DocumentExportTest.php).
