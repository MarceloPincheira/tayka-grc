# Proposal

## Why

El buscador global omite la biblioteca. Una consulta sobre recuperación ante desastres debe poder localizar una ficha de continuidad, un plan y una mención a DRP aunque no compartan el mismo título.

## What Changes

- Incorporar documentos autorizados por título, identificador y contenido a sugerencias y resultados completos.
- Admitir palabras separadas, tildes, fragmentos, singular y plural de desastres, términos equivalentes y siglas de continuidad.
- Mostrar estado y pasajes resaltados con enlaces a la versión permitida. Evitar volver a convertir archivos con cada pulsación.

## Capabilities

### New Capabilities

- `busqueda-documental` integra búsqueda y lectura segura de la biblioteca en GRC.

### Modified Capabilities

Se amplía de forma aditiva la experiencia de búsqueda inmediata del cambio aún abierto.

## Impact

Consultas de Workspace, servicios de biblioteca, caché privada, componentes de búsqueda, documentación y pruebas. Se mantienen rutas, atajos y autorización del servidor.
