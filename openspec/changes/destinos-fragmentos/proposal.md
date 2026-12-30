## Why

En la preparación manual de fragmentos, una conexión que solo admite información interna permite pedir una fuente de clasificación restringida y el servidor responde con una denegación. Una reducción posterior del permiso también puede dejar el selector desactualizado.

## What Changes

- Indicar la compatibilidad de la conexión con la fuente antes de revisar el texto.
- Calcular con la política vigente si la sesión admite fragmentos restringidos, incluso tras reducir sus permisos.
- Mantener el control del servidor sobre el registro concreto y la confirmación de envío.

## Capabilities

### New Capabilities

- `destinos-fragmentos` establece la selección del destino para la operación de contenido.

### Modified Capabilities

## Impact

Consulta de conexiones y formulario opcional de Asistencia local. Se conserva el consentimiento y no cambian permisos ni políticas.
