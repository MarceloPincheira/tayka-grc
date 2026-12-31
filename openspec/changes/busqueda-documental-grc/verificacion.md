# Verificación del buscador documental

## Comportamiento y TDD

- Se especificaron la visibilidad, la extracción y la relevancia antes de implementar. Las seis pruebas iniciales de extracción fallaron por la ausencia del servicio y del comando. Pasaron con conversión verificada de Markdown, DOCX y PDF, transcripción compatible y caché cifrada. Se añadió después una prueba de regresión del tratamiento de errores.
- Las cuatro pruebas de integración de búsqueda y las cuatro de permisos fallaron inicialmente por la ausencia de documentos autorizados en los resultados. Se verificaron las denegaciones junto a casos positivos para evitar que una lista siempre vacía pasara las pruebas.
- Las pruebas de términos cubrieron palabras separadas, pasajes y siglas. Se reprodujeron fallos adicionales de orden, términos invertidos y desempate de BCP. En igualdad de condiciones, un plan que también trata recuperación tiene preferencia sobre una mención aislada. La coincidencia literal conserva la prioridad.
- Vitest y los recorridos de interfaz detectaron primero la falta de estado y resaltado. Se comprobó el componente con datos sintéticos y se añadió un recorrido integrado que crea un borrador, lo encuentra por texto y abre la misma versión. Se corrigió la comprobación de URL para admitir el orden de parámetros que devuelve la aplicación.

## Comprobaciones de regresión

- Pest en base aislada pasó 118 pruebas con 2874 aserciones en las suites de términos, extracción, búsqueda, autorizaciones, espacio personal, biblioteca, transcripciones y documentos compartidos y Markdown.
- Vitest pasó 454 pruebas. Playwright pasó 19 recorridos de búsqueda en Chromium de escritorio y móvil emulado, con pruebas a 320 y 390 píxeles. La cadena de 1481 eventos de la base de recorridos conservó su integridad.
- Larastan, Pint en los 12 archivos PHP del cambio, comprobación de tipos de Vue y compilación de Vite completados. Vite avisó de fragmentos de más de 500 kB. Se regeneró el manual y se comprobaron los enlaces.
- En el servidor de desarrollo se contrastaron las sugerencias y los resultados con la biblioteca del perfil autorizado en una transacción de solo lectura. Los tres documentos esperados aparecieron entre los primeros cinco con «recuperación ante desastres», «recuperación ante desas», mayúsculas sin tildes, DRP y BCP. Coincidieron el orden de las dos vistas, los destinos y los resaltados.

## Seguridad y límites

| Marco y alcance | Evidencia del cambio |
| --- | --- |
| OWASP Top 10 A01, CIS 6 | El servidor comprueba la versión, la empresa, la vigencia y el acceso al archivo por petición. Las pruebas de revocación y de permisos de metadatos cubren sugerencias, resultados, filtros, referencias y favoritos. |
| OWASP Top 10 A02, CIS 3 | Los derivados se cifran con caducidad y se vinculan a la versión y huella del original. La caché no conserva autorizaciones. |
| OWASP Top 10 A03, CIS 16 | La consulta de ordenación recibe identificadores y puntuaciones parametrizados. Los fragmentos se representan como texto, incluso si incluyen etiquetas. |
| MITRE ATT&CK T1213 y T1005, CIS 8 | Se limitan los datos recuperables a los archivos autorizados de la biblioteca. Se excluyen adjuntos de evidencias. Se comprueba que la bitácora de búsqueda omita el texto consultado y extraído. |

La verificación se limita a esta capacidad. Quedan pendientes pruebas de carga con bibliotecas grandes y una comprobación en un iPhone físico. Los escaneos sin texto requieren transcripción. No se incorporó OCR ni se enviaron documentos a servicios externos.
