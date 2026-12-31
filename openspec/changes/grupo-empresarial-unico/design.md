## Context

La instalación usa una fila corporativa y un catálogo separado de empresas. Los servicios declarados conservan versiones propias. La custodia determina dónde se registran documentos nuevos.

## Goals / Non-Goals

Impedir dos identidades activas, mantener el directorio limpio y separar la selección de empresas del alcance colectivo. Conservar las sociedades, los certificados y las evidencias históricas.

## Decisions

- Restringir la fila corporativa a la clave única prevista. Al desactivar la identidad se conserva la revisión y se limpia la custodia. Serializar las escrituras del directorio y comprobar colisiones recíprocas normalizadas.
- Las declaraciones de servicio conservan instantáneas. Solo la configuración actual determina el nombre activo del grupo y la selección inicial de la matriz legal, con independencia de la custodia. Este criterio sustituye el uso de la última declaración como grupo predeterminado.
- Rectificar fichas heredadas por identificadores confirmados, comprobando alias exacto, referencias y revisión en transacción. Archivar todos los campos originales fuera de las empresas y auditar la operación. Probarla en una copia antes de aplicarla localmente.

## Risks / Trade-offs

Los homónimos o fichas con actividad requieren revisión individual. Sin confirmación de identidad se conservan. Queda abierta una eventual consolidación de empresas con expedientes operativos, que requiere reglas propias de traslado y autorización.
