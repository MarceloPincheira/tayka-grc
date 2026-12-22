# Flujos de trabajo en escritorio

Este informe recoge los recorridos iniciales de escritorio. La [revisión de navegación](../revision-navegacion.md) amplía la cobertura del menú del oficial e incluye también su perfil y la búsqueda. Se probaron los recorridos principales en Chromium a 1280 × 720 y la revisión documental también a 1440 × 900. En los módulos de consulta se siguió el registro que origina la información y se comprobó el resultado tras la operación.

## Cómo repetir la revisión

Ejecuta `sh bin/review-ux --flujos` desde la raíz con Docker y las imágenes del proyecto disponibles. Abre `storage/framework/testing/ux-flows/index.html`. El índice permite comparar los pasos a tamaño completo. Las capturas son locales, se reemplazan al repetir el comando y quedan fuera de Git. La [galería inicial](experiencia.md) se genera por separado con `sh bin/review-ux`.

El comando crea un proyecto efímero con base de datos, credenciales, compilación y archivos privados propios. El recorrido usa datos ficticios. Simula la confirmación de una entrega y utiliza enlaces de prueba sin abrir Slack ni enviar información a terceros. La batería general de `sh bin/verify` ejecuta las mismas pruebas de escritorio junto con las demás regresiones de navegador.

## Recorridos y resultados esperados

| Módulo | Pasos comprobados y resultado |
| --- | --- |
| Gobierno → Indicadores | Entrar desde Resumen o el menú. Filtrar por empresa, crear un resultado clave y registrar dos mediciones con coma decimal. El formulario usa la empresa filtrada, enfoca la primera medición y avisa si la fecha se repite. Tras recargar se conservan el valor, el historial y el estado respecto al umbral. |
| Bandeja | Abrir la campana, consultar un aviso con destino y terminar de leer los avisos sin enlace. Se conserva el filtro y el foco avanza hasta confirmar que no quedan pendientes. |
| Terceros → Proveedores y contratos | Abrir los contratos del proveedor, comprobar que el alta lo preselecciona, buscar por proveedor, cancelar el término con Escape y confirmarlo con una fecha pasada. El contrato finalizado se puede consultar con sus dependencias. El día de término está incluido en la vigencia. |
| Terceros → Clientes e integraciones | Abrir las integraciones desde el cliente y verificar la selección inicial. Comprobar que cambiar de sociedad borre el servicio incompatible y que el recorrido desde un proceso identifique la integración, el servicio y el cliente. |
| Controles | Revisar el resumen por alcance y consultar las evidencias, el historial y los vínculos en el panel lateral. Crear alcance, decidir aplicabilidad, solicitar respaldo, verificar el control y editar la obligación legal con la versión aprobada. Cambiar el respaldo conserva el texto de la obligación y su vigencia. También se prueba la correspondencia ISO–CIS y el registro de un resultado por activo. |
| Evidencias | Solicitar prórroga, resolverla, presentar, observar, corregir y aprobar. Cada versión requiere una decisión nueva. En otro recorrido, una segunda cuenta observa y aprueba con la segregación predeterminada. Para documentos se prueba revisión, corrección, publicación, lectura y retiro. El plazo se mantiene al buscar lectores. |
| Biblioteca | [Crear una ficha](../gestion-documental.md), dar formato sin sintaxis, insertar o pegar una tabla, comparar, publicar y descargar Word y PDF desde otra cuenta. Volver a editar mantiene disponible la versión vigente. El guardado sigue visible al buscar lectores. El acceso a la biblioteca y el retorno a solicitudes cambian la opción activa sin ocultar Bitácora a 1280 × 720. |
| Riesgos | Evaluar, corregir fechas incompatibles y pedir una excepción. El foco vuelve a la decisión pendiente y se comprueba su vigencia tras el voto. La aceptación deja trazabilidad del riesgo. |
| Acciones | Crear desde un hallazgo, adjuntar una evidencia en el avance y seleccionarla otra vez al 100 %. La pantalla identifica la evidencia ya vinculada y explica lo necesario para cerrar. |
| Incidentes | Registrar el incidente de un servicio, documentar seguimiento, pasar a cerrado y encontrarlo tras actualizar el listado. |
| Auditorías | Registrar una auditoría cuyo período ya terminó, crear una no conformidad y volver al hallazgo después de cerrar la acción. Se distinguen el fin del período y el cierre del hallazgo. |
| Comité | Preparar sesión, votar con otra cuenta, revisar y firmar el acta, oficializarla y registrar una enmienda. La acción vinculada parte de la sociedad de origen cuando está autorizada. También se prueba la revocación de una suplencia programada. |
| Terceros → Debida diligencia | Confirmar respuestas, cerrar revisión, preparar un ZIP, descargarlo y registrar la entrega simulada. Solo aparecen remitentes habilitados. Antes de la descarga se explica el requisito. Tras confirmar se puede preparar otra versión desde el paquete. |
| Comunicaciones | Activar canales, guardar un mensaje y una nota privada, desactivar el canal con un borrador abierto y consultar el historial. El borrador queda bloqueado para evitar un cambio involuntario de canal. Los avisos nuevos de compromisos enlazan a la entrada autorizada. |
| Excel | Crear plantilla, exportar, importar, corregir cargo y plazo, aplicar y reabrir la carga. La reversión enfoca el motivo, se puede cancelar y deja su estado en el historial. |
| Organización | Registrar ficha y cuenta, trasladar, revisar permisos y confirmar la baja. Para asignaciones se corrige un período inválido y se comprueba el fin de vigencia sin perder el historial. |
| Accesos | Solicitar, aprobar, justificar y verificar el permiso. Al volver a la ficha se conserva el contexto. La baja revoca la concesión. |
| Bitácora | Desde el alta del indicador, consultar su historial completo. Se filtra por tipo e identificador para impedir que coincidan objetos distintos con el mismo número. |
| Perfil | Corregir una confirmación de contraseña, cambiar nombre y foto, eliminar la foto, cambiar la contraseña y volver a entrar con segundo factor. |
| Búsqueda | Localizar por nombre un activo recién creado y abrir su impacto. Comprobar con una cuenta de lectura que solo encuentra el activo autorizado. |

## Evidencia reproducible y límites

- [Panel, contratos, comunicaciones y bitácora](../../tests/browser/ciclo-trabajo.spec.ts), [avisos y perfil](../../tests/browser/personal.spec.ts), [búsqueda y permisos](../../tests/browser/audit-navigation.spec.ts) e [inventario y matriz RACI](../../tests/browser/workspace.spec.ts).
- [Organización, perfil y accesos](../../tests/browser/ciclo-administracion.spec.ts), [entregas a terceros](../../tests/browser/audit-delivery.spec.ts) y [cargas y reversión](../../tests/browser/exchange.spec.ts).
- [Editor visual, tablas y biblioteca](../../tests/browser/ciclo-markdown.spec.ts), [aplicabilidad, control, evidencia y documentos](../../tests/browser/ciclo-cumplimiento.spec.ts), [riesgos, comité, acciones, incidentes y auditorías](../../tests/browser/ciclo-riesgo.spec.ts) y [comprobaciones de permisos](seguridad.md).

Los recorridos cubren estados representativos y recuperación de errores. No abarcan todas las combinaciones de perfiles, vencimientos o datos históricos. Una prueba de evidencia utiliza la excepción de autoaprobación en una sociedad ficticia y otra conserva la separación de funciones. El cierre de la acción también usa una sociedad aislada con la excepción. Quedan pendientes pruebas con usuarios finales, otros navegadores y lectores de pantalla reales.
