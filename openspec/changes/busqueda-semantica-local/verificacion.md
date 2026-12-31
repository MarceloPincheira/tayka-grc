# Verificación de la búsqueda semántica local

## Alcance y pruebas previas

Se especificó la combinación de códigos, texto y significado en el mismo buscador. En el primer ciclo de integración, doce pruebas fallaron y una pasó. Faltaban puntuaciones, orden híbrido y comprobaciones de autorización. La preparación anticipada del modelo tuvo su propio fallo inicial. Las pruebas de pasajes y presentación en Vue se complementaron con recorridos de navegador. Una regresión posterior reprodujo en tres casos la reutilización de un rol cargado antes de una baja concurrente. Se corrigió la recarga del actor al comprobar resultados y referencias.

## Resultados

- Las pruebas de integración comprueban filtros, orden, páginas, códigos, consultas breves, puntuaciones inválidas, errores del motor y revocaciones. Los escenarios con respuestas controladas verifican qué textos llegan al servicio.
- Las cinco pruebas de Python pasaron con el servicio aislado. Cubren paráfrasis y negativos, la expulsión de vectores en memoria, las entradas inválidas, la ocupación del motor y su contrato HTTP.
- En Chromium de escritorio y móvil emulado se creó un borrador sintético, se hizo una pregunta con otras palabras y se abrió el pasaje marcado **Por significado**. Se verificó también el funcionamiento del acceso rápido y las sugerencias. Los [recorridos conjuntos y los comandos](../evidencias-ocr-controles-iso/verificacion.md) incluyen el buscador documental.
- La [operación local](../../../README.md#búsqueda-local-y-lectura-de-evidencias) permite preparar la caché o desactivar la inferencia.

## Seguridad y decisiones pendientes

| Ámbito | Evidencia |
| --- | --- |
| OWASP Top 10 A01, CIS Controls 6 | Autorización de cada fuente antes de puntuar. Pruebas de pérdida de rol, vigencia y desactivación de cuenta durante la consulta. |
| OWASP Top 10 A02 y A03, CIS Controls 3 y 16 | Pesos verificados en la compilación, servicio interno sin salida a Internet, sin puertos publicados y con almacenamiento de solo lectura. El motor entrega números validados. Las rutas se construyen en Laravel y Vue presenta los pasajes como texto. |
| MITRE ATT&CK T1213 y T1005, CIS Controls 8 | Pruebas de exclusión de contenido ajeno y de omisión de textos en la bitácora. Los vectores temporales están en memoria y el motor no registra los cuerpos de las consultas. |

La similitud mínima inicial es 0,60. Se prioriza el texto ante indisponibilidad o demora del motor. Queda medir precisión, consumo y latencia bajo carga representativa antes de cambiar ese umbral. El servicio usa una red privada de la instalación. Un despliegue distribuido requeriría revisar el aislamiento entre hosts.
