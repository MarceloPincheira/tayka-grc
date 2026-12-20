## Context

La función 12 mantiene catálogos independientes y asignaciones por empresa y vigencia. Se autorizó cargar ejemplos sintéticos en la instalación local actual.

## Goals / Non-Goals

Permitir corregir una entrada sin recrear vínculos. Conservar los datos anteriores y las cuentas existentes. Las credenciales, permisos efectivos de personas reales, tokens, sesiones y colas quedan fuera de la carga.

## Decisions

- Editar por catálogo e identificador con validación, revisión optimista, bloqueo y bitácora. Permitir descripciones opcionales de hasta 4000 caracteres, incluidas las de registros previos.
- Mantener la selección de la función en Asignaciones y mostrar su descripción. Permitir crearla desde el formulario.
- Reservar la carga a un comando explícito local o de pruebas. Usar sociedades y nombres identificables como ejemplos, cuentas ficticias sin credenciales utilizables, referencias reales entre módulos y documentos cifrados. Serializar la carga y conservar una marca de que terminó.

## Risks / Trade-offs

Cambiar un nombre se refleja en las consultas del catálogo. Excel debe invalidar una vista previa si el mismo nombre pasa a designar otro cargo. Los ejemplos aparecen en filtros e indicadores globales. El historial de alcance del grupo es único. Si ya hay una declaración, la carga la conserva.

## Migration Plan

Agregar campos sin alterar claves. Probar conservación, permisos, revisión simultánea y doble ejecución en una base aislada antes de usar el comando local.

## Open Questions

Ninguna para estos dos recorridos.
