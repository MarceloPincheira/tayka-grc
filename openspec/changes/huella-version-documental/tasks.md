# Tasks

## 1. Huellas documentales

- [x] 1.1 Probar y exponer el detalle autorizado de fuente, historial y emisiones sin ampliar el listado.
- [x] 1.2 Probar y añadir la referencia de la fuente a las nuevas copias con plantilla respetando las anteriores.
- [x] 1.3 Probar y mostrar identificación, consulta y copia accesible en Biblioteca, control de versiones, lectura y revisión.
- [x] 1.4 Probar la identificación de las descargas y el tratamiento de archivos alterados.
- [x] 1.5 Verificar los flujos de carga y edición en navegador, regresiones de permisos y análisis del proyecto.

## Evidencia de pruebas

Antes de implementar, siete pruebas del detalle recibieron 404. Otras siete detectaron la ausencia de la huella en las plantillas o la reutilización de la presentación anterior. Cuatro pruebas de descarga detectaron la falta de identificación de las copias y del Markdown transformado, y una respuesta 500 al recuperar una copia alterada. Cinco recorridos de navegador fallaron al buscar el panel o las huellas en la tabla.

La primera ejecución de Vitest se detuvo al importar el módulo pendiente. Sus comprobaciones de permisos, respuestas tardías y borradores se cuentan como regresión, al igual que la copia manual sin acceso al portapapeles y la revisión visual en ambos temas.
