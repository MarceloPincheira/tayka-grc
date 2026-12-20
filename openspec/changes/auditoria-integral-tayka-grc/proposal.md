# Proposal

## Why

La primera implementación cubre las 28 funciones en distintos niveles y conserva diez tareas abiertas. La lectura inicial detectó permisos por registro ambiguos en inventario, avisos que sobreviven a la asignación y diferencias de validación de Excel. Hace falta verificar la experiencia real de cada perfil y corregir las brechas locales con pruebas reproducibles.

## What Changes

- Contrastar cada función de GRC-alcance-funcional.md con sus flujos, denegaciones, persistencia y pruebas. Incluir comité, suplencias, comunicaciones, búsqueda e intercambio.
- Corregir accesos y vigencias al consultar información derivada, cambiar responsables, ejecutar recurrencias y descargar o importar archivos.
- Hacer operable la navegación por teclado y en pantallas estrechas. Verificar flujos de negocio y documentar su uso.
- Simplificar el trabajo diario en todos los módulos. Separar consulta, registro y configuración, y repetir la inspección visual con ejemplos en escritorio y móvil.
- Medir carga y concurrencia en instalaciones aisladas, revisar controles defensivos y registrar los hallazgos pendientes por gravedad y dependencia.

## Capabilities

### New Capabilities

- `aceptacion-funcional` mantiene evidencia verificable por función y perfil.
- `vigencia-transversal` conserva los límites de acceso al pasar entre módulos y ejecutar operaciones diferidas.
- `navegacion-accesible` garantiza recorridos de negocio con teclado y en móvil.
- `verificacion-operativa` permite reproducir controles de seguridad y mediciones con datos aislados.

### Modified Capabilities

## Impact

Afecta al monolito Laravel, consultas, esquema aditivo, interfaz Inertia con Tailwind y componentes del libro de estilo, pruebas en Docker y guías. Complementa el cambio desarrollo-completo-tayka-grc, aún sin archivar. Se mantienen las decisiones del propietario, la exclusión de IA y las verificaciones que requieren proveedores, infraestructura o aceptación humana. No se usan datos de producción.
