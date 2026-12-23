# Revisión de navegación y experiencia de uso

## Recorrido de revisión

La opción **Mi trabajo** está junto a Resumen. Reúne lo que te corresponde hacer. **Bandeja** conserva los avisos, incluidos los que ya leíste. Abrir un aviso no completa una tarea.

| Dónde empezar | Qué probar | Resultado esperado |
| --- | --- | --- |
| Buscador superior | Escribe «procesos», pulsa ↓ y después Enter. Repite con «plantillas» si gestionas la biblioteca. | Se abre la pestaña indicada. Escape vuelve al campo. Enter desde el campo muestra la búsqueda completa. |
| Mi trabajo | Elige un tipo de pendiente y busca parte del título. Alterna Agenda, Semana y Mes. | Los filtros se mantienen al cambiar de vista. «Limpiar filtros» recupera el conjunto completo. Las tareas sin fecha están en la agenda. |
| Capacitación | Con la cuenta convocada, abre el curso desde Mi trabajo. | Vas a tu propia evaluación. El curso desaparece de la agenda cuando cumples los requisitos de aprobación. |
| Personas y cuentas | Abre una ficha, filtra por otra persona y vuelve a limpiar la búsqueda. Entra en sus asignaciones. | La ficha vinculada no se sustituye silenciosamente. Las asignaciones muestran la persona elegida. |
| Bandeja | Abre un aviso pendiente por cambio de organización. | Accesos muestra la cuenta que debes revisar. «Registrar revisión» sigue requiriendo tu decisión. |
| Biblioteca | Abre una versión anterior, recarga y abre Aprobaciones e impacto cuando esté disponible. | La versión abierta coincide con la URL y con la información de aprobaciones e impacto. Un enlace obsoleto ofrece una salida. |
| Incorporar SGSI | Abre la revisión de un fragmento desde un archivo. | Asistencia local conserva el archivo de origen. La preparación es opcional y exige autorización antes de compartir el contenido. |
| Relaciones y eficacia | Selecciona empresa y origen, cambia a Revisiones y recarga. | Al volver al mapa, se conserva el origen dentro del alcance disponible. |
| Auditorías | Localiza un hallazgo por su nombre en la búsqueda o en Resumen. | El enlace lleva al hallazgo dentro de la auditoría. |
| Debida diligencia | Filtra cuestionarios, abre una pregunta ya respondida o una entrega y regresa al listado. | Se destaca la pregunta o entrega elegida y se conservan los filtros durante ese recorrido. |
| Privacidad, Cambios y Continuidad | Abre un registro desde una página posterior y guarda una modificación en datos de prueba. | La acción vuelve al registro y conserva la página de origen. Las solicitudes de privacidad se enfocan individualmente. |
| Excel | Busca un proceso de intercambio por número o plantilla. | El historial muestra las coincidencias y permite limpiar la búsqueda. |

## Criterios de la interfaz

- Las sugerencias de secciones se calculan en el navegador a partir de la navegación disponible. El texto se envía para buscar registros al presentar la búsqueda. El servidor vuelve a comprobar el acceso a los datos.
- Los enlaces utilizan identificadores para retomar una tarea. El mapa guarda la selección en la URL y deja el texto de búsqueda en la página. El listado de cuestionarios conserva sus filtros durante la navegación interna.
- Una persona que administra cursos puede ver el seguimiento del programa en Capacitación. Su agenda solo contiene cursos que debe realizar personalmente.
- En el directorio, una ficha ausente o filtrada requiere una selección explícita para operar sobre otra persona.
- Los enlaces de Asistencia local permiten preparar una revisión. El servidor comprueba la clasificación y los permisos vigentes antes de compartir el contenido.

## Cómo reproducir la revisión

Desde la raíz del repositorio, con los servicios de desarrollo disponibles, `just frontend-test` ejecuta la comprobación de tipos, Vitest y los casos del conector. `just test` ejecuta Pest en el entorno de pruebas. Con la interfaz compilada, `just browser-test` recorre la aplicación en el navegador de pruebas.

`sh bin/review-ux` prepara ejemplos aislados, comprueba las vistas y genera una galería en `storage/framework/testing/ux-review/index.html`. La galería reúne las secciones visibles para el oficial de pruebas, su perfil y la búsqueda en tres tamaños de pantalla. Las capturas se generan localmente y quedan fuera de Git.

La [evidencia técnica](../openspec/changes/revision-navegacion-global/verificacion.md) distingue los fallos reproducidos de las pruebas de regresión y describe el alcance de seguridad.
