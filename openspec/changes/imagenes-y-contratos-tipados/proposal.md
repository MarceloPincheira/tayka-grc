## Why

Las herramientas de compilación y navegador tenían avisos altos en componentes incluidos en sus imágenes. La evidencia de web ya no corresponde a su versión actual. El nivel 6 de Larastan detectó 453 diagnósticos de tipado que dificultan entender los datos intercambiados por las capas del proyecto.

## What Changes

- Corregir los componentes de las imágenes y comprobar los paquetes de las cinco imágenes de Compose con la base de avisos actualizada.
- Hacer explícitos los contratos de colecciones, filas y retornos. Adoptar el nivel 6 en local y CI si se resuelven los diagnósticos manteniendo las rutas y las pruebas.
- Documentar la verificación, los cambios de versión y cualquier limitación pendiente.

## Capabilities

### New Capabilities

- `calidad-de-construccion` — Imágenes de servicios y herramientas actualizables y análisis estático estricto en contenedores.

## Impact

Construcción Docker, controles de calidad, PHP de los módulos, migraciones y pruebas. Se conservan los datos, la interfaz pública, las políticas y el comportamiento del SGSI.
