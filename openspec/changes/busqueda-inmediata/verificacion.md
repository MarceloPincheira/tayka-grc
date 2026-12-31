# Verificación de la búsqueda de cabecera

## TDD

- Cuatro pruebas de servidor fallaron primero con 404. Tras implementar la ruta y la consulta, pasaron siete pruebas de búsqueda con 171 aserciones en Pest. Se verificaron denegaciones, vigencia, orden, límite y contenido público de la respuesta.
- Se comprobó primero el fallo del historial temporal y luego pasaron sus cuatro pruebas unitarias. Se probaron el cambio de sesión, los duplicados y el almacenamiento no disponible.
- Cuatro recorridos fallaron por ausencia del panel. Se verificaron foco, atajo, sugerencias, cancelación, errores, historial y cierre. En la regresión móvil se corrigió la prueba de toque exterior porque el panel cubría el título que se intentaba pulsar.

## Regresión y seguridad

Pasaron los lotes finales de 34 recorridos en Chromium y 10 en WebKit con búsqueda y perfil, 451 pruebas de interfaz y 121 de servidor seleccionadas. Pasaron la comprobación de tipos y la compilación. Se validó la cadena de 5148 eventos de la base aislada.

Para OWASP A01 y A07, MITRE ATT&CK T1213 y CIS Controls 3, 6 y 8 se revisaron los datos expuestos, la autorización y el registro de consultas. La ruta usa el actor de sesión y el mismo alcance que la búsqueda completa. Devuelve JSON privado sin caché. La bitácora de sugerencias solo recibe longitud y número de coincidencias. El historial de la pestaña contiene hasta cinco términos confirmados, sin resultados, y puede borrarse. Sigue pendiente medir la carga con consultas concurrentes y comprobar el teclado virtual y el lector de pantalla en un dispositivo físico.
