## Why

La cuenta muestra el nombre y el correo en Mi perfil, pero para conocer su rol hay que abrir el menú lateral. En móvil el menú suele estar cerrado.

## What Changes

- Mostrar en la cabecera de Mi perfil los roles asignados a la cuenta en Tayka GRC, con los nombres de Organización y Accesos.
- Indicar cuándo la cuenta carece de un rol asignado. Conservar la lectura con texto ampliado y en las tres pestañas.

## Capabilities

### New Capabilities

- `roles-en-perfil` presenta los roles de la cuenta autenticada en modo de consulta.

### Modified Capabilities

Ninguna.

## Impact

Vista de perfil y pruebas. Se usa la proyección de sesión existente, sin cambios en el servidor ni en los permisos.
