# Manual de uso de Tayka GRC

Encuentra tu tarea, sigue los pasos en pantalla y comprueba el resultado. Si acabas de recibir tu cuenta, empieza por el [primer acceso](01-primeros-pasos.md#iniciar-sesión-por-primera-vez). Si ya tienes un aviso, ve a [resolver un pendiente](01-primeros-pasos.md#resolver-un-pendiente). También puedes [ajustar la accesibilidad](01-primeros-pasos.md#consultar-tu-rol-y-ajustar-la-accesibilidad) o [buscar un registro](01-primeros-pasos.md#buscar-ordenar-y-volver-a-un-registro).

**Para leer sin conexión**, abre [index.html](index.html) desde una copia local de la carpeta `docs/manual`. Puedes buscar por palabra, ampliar las capturas e imprimir el capítulo abierto. Conserva el resto del proyecto para abrir también las referencias técnicas. En el repositorio puedes navegar directamente por los capítulos en Markdown.

## Encuentra tu tarea

| Capítulo | Qué puedes hacer |
| --- | --- |
| [01 · Primeros pasos y trabajo diario](01-primeros-pasos.md) | Vincular el autenticador, revisar la agenda, buscar, ordenar, guardar favoritos y usar la bandeja y las comunicaciones. |
| [02 · Organización y accesos](02-organizacion.md) | Configurar sociedades, dar de alta personas, asignar cargos, tramitar permisos, suplencias y bajas. |
| [03 · Inventario y dependencias](03-inventario.md) | Registrar activos, procesos, contratos e integraciones y averiguar qué servicios dependen de ellos. |
| [04 · Controles y aplicabilidad](04-controles.md) | Definir el alcance, evaluar controles, vincular marcos, probar medidas y analizar brechas de madurez. |
| [05 · Biblioteca y evidencias](05-documentos.md) | Publicar versiones, confirmar lecturas, pedir respaldos, corregir observaciones y comprobar vigencia. |
| [06 · Riesgos y acciones](06-riesgos.md) | Calcular la exposición, interpretar las matrices, simular mejoras y verificar el efecto del tratamiento. |
| [07 · Incidentes, auditorías y continuidad](07-incidentes.md) | Registrar un incidente, revisar hallazgos, fijar objetivos de recuperación y probar el plan. |
| [08 · Debida diligencia](08-terceros.md) | Distribuir preguntas, revisar respuestas y autorizar y confirmar una entrega a terceros. |
| [09 · Panel, comité y revisión de dirección](09-gobierno.md) | Medir indicadores, votar, conservar cortes, emitir informes, cerrar acuerdos y consultar la bitácora. |
| [10 · Capacitación, cambios y privacidad](10-operaciones.md) | Publicar campañas, evaluar, validar certificados, autorizar cambios y gestionar tratamientos de datos. |
| [11 · Excel, incorporación y asistentes](11-integraciones.md) | Importar y exportar, cotejar fuentes del SGSI y administrar las conexiones locales y remotas. |

Las palabras en **negrita** identifican opciones y campos de la aplicación. La flecha indica el siguiente lugar que debes abrir. Las capturas usan datos ficticios. Tu menú depende de tu rol, los permisos sobre cada empresa y registro y la vigencia de tus asignaciones.

## Por dónde empezar según tu trabajo

- **Administras la instalación.** Sigue el [primer arranque](../../README.md#primer-arranque-local), [configura la organización](02-organizacion.md#registrar-sociedades-y-configurar-el-grupo) y [habilita las cuentas](02-organizacion.md#crear-una-ficha-y-habilitar-la-cuenta). Pide a otra persona autorizada que resuelva las solicitudes de acceso que te afecten.
- **Coordinas el SGSI.** Identifica responsables y servicios, registra el [inventario](03-inventario.md#registrar-información-sistemas-y-procesos), define el [alcance](04-controles.md#declarar-el-grupo-y-crear-el-alcance-de-un-servicio) y decide qué controles aplican. Si ya tienes información, revisa primero cómo [incorporar los originales](11-integraciones.md#crear-un-lote-privado-y-cotejar-los-originales).
- **Eres responsable de un proceso.** Entra en **Mi trabajo**, revisa [las evidencias solicitadas](05-documentos.md#presentar-revisar-y-corregir-una-evidencia) y actualiza [tus acciones](06-riesgos.md#compartir-una-acción-y-verificar-su-resultado). Comprueba el plazo de cada tarea.
- **Participas en una auditoría.** Confirma el período y las empresas del [expediente](07-incidentes.md#preparar-una-auditoría-y-limitar-la-lectura-externa). Si tienes acceso temporal, verifica la fecha de término y los documentos disponibles.
- **Integras el comité o la dirección.** Parte del [panel ejecutivo](09-gobierno.md#interpretar-el-panel-ejecutivo), consulta los respaldos y revisa el [asunto sometido a votación](09-gobierno.md#llevar-un-asunto-a-votación) antes de decidir.

## Ejemplo de principio a fin

Antes de la revisión de dirección necesitas comprobar que el equipo puede restaurar el servicio de reservas en el tiempo acordado.

1. **Define qué verificar.** Abre la [ficha del control](04-controles.md#encontrar-un-control-y-comprobar-su-cobertura) y comprueba el servicio, el período y el cargo responsable.
2. **Solicita la prueba.** En [Evidencias](05-documentos.md#solicitar-evidencias-y-programar-entregas), pide el resultado fechado de la restauración y el tiempo medido.
3. **Revisa la entrega.** Si solo recibes el registro de una copia de seguridad, usa [Observar](05-documentos.md#presentar-revisar-y-corregir-una-evidencia) para pedir el resultado de la restauración. Comprueba cuánto tardó el equipo y si recuperó los datos necesarios.
4. **Corrige las desviaciones.** Si la prueba falla, documenta la causa, asigna una [acción correctiva](06-riesgos.md#compartir-una-acción-y-verificar-su-resultado) y pide una nueva prueba. Comprueba su eficacia antes de cerrar la acción.
5. **Informa del resultado.** Vuelve al control y verifica la cobertura. En [Revisión de dirección](09-gobierno.md#conservar-un-corte-y-emitir-el-informe), conserva un corte, compara las cifras con la revisión anterior y emite el informe cuando estén disponibles todas las fuentes.

## Dudas frecuentes

| Situación | Qué comprobar |
| --- | --- |
| Leí el aviso y la tarea sigue abierta | Abre **Mi trabajo**. Leer un aviso y completar la tarea son operaciones distintas. |
| Falta una opción o un registro | Limpia los filtros y verifica empresa, alcance, fechas y permiso en **Mis accesos** o **Organización → Accesos**. |
| El control está implementado y aún falta verificarlo | Abre el [detalle del control](04-controles.md#evaluar-la-implementación-y-verificar-el-respaldo) y comprueba la aprobación, la vigencia y el período de cada evidencia. |
| El color de la celda y el puntaje parecen distintos | Consulta los [ejemplos de las matrices](06-riesgos.md#interpretar-las-matrices-y-localizar-escenarios). En la distribución, la inicial de la banda indica el nivel de la base y el número central cuenta escenarios. |
| El destinatario indica que no recibió el paquete | Comprueba quién debía enviarlo y si hay [constancia de entrega](08-terceros.md#entregar-el-archivo-y-dejar-constancia). La descarga por sí sola no confirma el envío. |
| El informe no se puede emitir | Comprueba si el corte es parcial y revisa los permisos sobre las fuentes que faltan. Conserva un nuevo corte completo. |

## Términos de uso frecuente

- **SGSI** significa sistema de gestión de seguridad de la información. El **alcance** delimita qué servicios, empresas y períodos cubre la evaluación.
- El **OSI** es el oficial de seguridad de la información. Administra los accesos y tramita las solicitudes de permisos.
- Un **cargo** reúne responsabilidades. La persona que lo desempeña es su **titular**. La **cuenta** identifica a quien entra en la aplicación.
- La **declaración de aplicabilidad** o **SoA** documenta qué controles se incluyen o excluyen y por qué. La **evidencia** permite comprobar la implementación.
- El **riesgo inherente** describe la exposición inicial. El **residual actual** refleja la protección comprobada. Una **simulación** permite estimar un cambio antes de registrarlo.
- Un **corte** conserva cifras y referencias de una revisión. La **bitácora** permite reconstruir quién realizó una operación y cuándo.

## Índice por función

Los números siguientes corresponden al [alcance funcional del proyecto](../../GRC-alcance-funcional.md). Los capítulos agrupan varias funciones por tarea. Hay 28 funciones activas y una entrada retirada que conserva su número.

| N.º | Función | Instrucciones |
| --- | --- | --- |
| 01 | Usuarios y cuentas | [Crear una ficha y habilitar la cuenta](02-organizacion.md#crear-una-ficha-y-habilitar-la-cuenta) |
| 02 | Activos | [Registrar activos y procesos](03-inventario.md#registrar-información-sistemas-y-procesos) |
| 03 | Proveedores | [Identificar empresas usuarias](03-inventario.md#registrar-un-proveedor-y-sus-empresas-usuarias) |
| 04 | Clientes e integraciones | [Vincular cliente y entorno](03-inventario.md#registrar-un-cliente-y-una-integración) |
| 05 | ISO 27001 | [Consultar requisitos y controles](04-controles.md#consultar-iso-27001-e-iso-27002) |
| 06 | ISO 27002 | [Consultar la guía de implementación](04-controles.md#consultar-iso-27001-e-iso-27002) |
| 07 | CIS Controls | [Seleccionar salvaguardas](04-controles.md#registrar-la-declaración-de-aplicabilidad-y-revisar-cis-controls) |
| 08 | CIS Benchmarks | [Registrar resultados técnicos](04-controles.md#registrar-resultados-de-cis-benchmarks) |
| 09 | Madurez inspirada en COBIT | [Comparar el nivel actual con la meta](04-controles.md#comparar-madurez-brechas-y-radar) |
| 10 | Matriz RACI | [Distribuir responsabilidades](02-organizacion.md#distribuir-responsabilidades-y-resolver-vacantes) |
| 11 | Guardias y escalamiento | Retirada del alcance. No hay un módulo de guardias. |
| 12 | Organización | [Configurar la organización](02-organizacion.md#registrar-sociedades-y-configurar-el-grupo) |
| 13 | Alcance del SGSI | [Declarar las sociedades y servicios](02-organizacion.md#declarar-el-alcance-y-registrar-un-servicio-compartido) |
| 14 | Dependencias | [Recorrer el mapa de impacto](03-inventario.md#recorrer-dependencias-y-comprobar-el-impacto) |
| 15 | Permisos y solicitudes | [Resolver y revocar accesos](02-organizacion.md#solicitar-decidir-y-revocar-accesos) |
| 16 | Matriz de riesgos | [Evaluar un escenario](06-riesgos.md#registrar-un-escenario-y-elegir-el-método) |
| 17 | Plan de tratamiento de riesgos | [Decidir el tratamiento](06-riesgos.md#decidir-cómo-tratar-el-riesgo) |
| 18 | Cuestionarios y entregas a terceros | [Preparar y entregar respuestas](08-terceros.md#crear-un-cuestionario-o-repetir-una-solicitud) |
| 19 | Declaración de aplicabilidad | [Documentar la decisión](04-controles.md#registrar-la-declaración-de-aplicabilidad-y-revisar-cis-controls) |
| 20 | Matriz legal y regulatoria | [Registrar una obligación](04-controles.md#registrar-una-obligación-en-la-matriz-legal) |
| 21 | Correspondencia entre controles | [Vincular ISO y CIS](04-controles.md#vincular-controles-y-reutilizar-evidencia) |
| 22 | Ciclo de vida documental | [Preparar una versión](05-documentos.md#crear-un-documento-o-preparar-una-nueva-versión) |
| 23 | Solicitudes y revisión de evidencias | [Programar una entrega](05-documentos.md#solicitar-evidencias-y-programar-entregas) |
| 24 | Distribución y toma de conocimiento | [Registrar la lectura](05-documentos.md#encontrar-una-versión-y-confirmar-tu-lectura) |
| 25 | Incidentes | [Registrar las primeras medidas](07-incidentes.md#registrar-un-incidente-y-sus-primeras-medidas) |
| 26 | Auditorías | [Preparar el expediente](07-incidentes.md#preparar-una-auditoría-y-limitar-la-lectura-externa) |
| 27 | Planes de acción | [Asignar y verificar acciones](06-riesgos.md#compartir-una-acción-y-verificar-su-resultado) |
| 28 | Panel ejecutivo | [Leer cifras y abrir el detalle](09-gobierno.md#interpretar-el-panel-ejecutivo) |
| 29 | Integración con inteligencia artificial | [Autorizar consultas y revocar conexiones](11-integraciones.md#consultar-desde-chatgpt-o-claude-y-revocar-conexiones) |

[Volver al índice de capítulos](#encuentra-tu-tarea) · [Abrir primeros pasos →](01-primeros-pasos.md)
