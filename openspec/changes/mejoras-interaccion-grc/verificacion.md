# Verificación de interacción

## Pruebas antes del cambio

En Chromium y WebKit se detectaron objetivos táctiles de 32 y 40 px y un panel de solicitudes que admitía desplazamiento horizontal. Se comprobó la ausencia del borrado con retorno de foco. En espera el botón de prueba crecía de 90 a 114 px y desplazaba la acción vecina.

## Resultado y regresiones

- Pasaron 20 recorridos en Chromium, 8 en WebKit y 146 de regresión en Chromium. Se revisaron adjuntos, fecha, navegación, texto ampliado, ancho útil y desplazamiento del panel con tamaños de móvil. El panel conserva el desplazamiento vertical y las tablas extensas conservan su propio desplazamiento.
- Los controles compartidos ofrecen áreas de 48 px con puntero grueso, borrado accesible y botones de ancho estable. La guía recoge los criterios y las referencias de diseño.
- Se comprobó además el foco compuesto y la interacción táctil en el último lote de 34 recorridos en Chromium. Queda pendiente la prueba física del rebote de Safari y de los lectores de pantalla en dispositivos reales.

## Seguridad

Revisión acotada a OWASP A01 y A03, MITRE ATT&CK T1059.007 y CIS Control 16. Se mantienen los controles de servidor, el escape de Vue y la validación de archivos. El borrado actúa sobre el campo local. La prueba de integridad posterior validó 5148 eventos sintéticos. Queda pendiente la evaluación integral de seguridad del despliegue.
