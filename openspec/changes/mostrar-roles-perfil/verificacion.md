# Verificación del rol de la cuenta

## TDD y regresiones

Los seis casos de perfil en Chromium fallaron primero por ausencia de los roles. Pasaron después del cambio, junto con los recorridos de edición. Se repitieron en Chromium y WebKit para cuentas con uno, varios y ningún rol. Se comprobó la lectura a 320 px con texto ampliado y la permanencia del rol en las tres pestañas.

La comprobación en Pest de la identidad de sesión frente a parámetros ajenos se añadió como regresión posterior. Se incluyeron edición, autenticación y segundo factor. Queda pendiente la prueba con lector de pantalla físico.

## Seguridad

Alcance de OWASP A01 y A07, MITRE ATT&CK T1078 y CIS Control 6. Las etiquetas derivan de los roles de plataforma de la sesión autenticada. La edición del perfil no incluye roles y no cambia permisos ni cargos. Las pruebas no sustituyen la revisión integral de cuentas y accesos en el despliegue.
