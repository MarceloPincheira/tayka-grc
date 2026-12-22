# Verificación de los avisos

## Desarrollo guiado por pruebas

- Las pruebas HTTP de visibilidad y navegación reprodujeron la salida a un listado genérico. Cubren avisos históricos y nuevos, versiones concretas, cambios de estado, pérdidas de permisos, apertura repetida y manipulación del destino. Las pruebas de interfaz de avisos y de selección de revisión se ejecutaron antes de incorporar los resolutores.
- El recorrido de cumplimiento en Playwright abrió desde la bandeja una versión aprobada y desde la campana una lectura tras publicación. La prueba adicional de ubicación falló porque la acción aparecía debajo del contenido. Tras moverla al inicio de la ficha se ve completa a 360 píxeles.
- Regresión de los recorridos de revisión y uso personal en escritorio y móvil. Se distingue el marcado manual de la apertura y de la confirmación documental. Los avisos informativos carecen de flecha.

## Controles y límites

- OWASP A01, MITRE ATT&CK T1078 y CIS 6. La visibilidad se evalúa por usuario y se vuelve a consultar al abrir. Los destinos se derivan de eventos y registros autorizados.
- OWASP A08, MITRE ATT&CK T1565.001 y CIS 16. Las pruebas cubren claves inválidas y versiones dañadas. Ni el mensaje ni un destino enviado por el cliente determinan la acción.
- Queda pendiente comprobar con los perfiles de cada implantación la correspondencia entre las políticas locales y los destinos disponibles. Este cambio no migra avisos ni publica documentos.
