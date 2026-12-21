## Context

La función 29 adelanta la lectura delegada. Las sesiones web usan Fortify, las autorizaciones dependen del rol y también de recursos, empresa, suplencia y vigencia. El transporte MCP comparte las consultas y políticas de la aplicación.

## Goals / Non-Goals

Compatibilidad con dos clientes OAuth registrados por el administrador, sin rol de IA, acceso directo a SQL, mutaciones de negocio ni envío automático de adjuntos. El usuario revisa las categorías y los campos antes de conectar. La integración no llama a modelos externos por su cuenta.

## Decisions

- Laravel MCP sirve HTTP en /mcp. Laravel Passport tramita la autorización con PKCE S256 y credenciales de corta duración. Usar un solo recurso canónico por instalación y clientes dedicados con retornos HTTPS exactos. No abrir el registro dinámico.
- Una conexión por usuario y cliente conserva las categorías autorizadas y la versión de sesión. La configuración impone un máximo y la política de dominio se vuelve a comprobar en cada petición. Excluir sesiones web como autenticación del transporte MCP.
- Mantener separado el consentimiento web de las consultas remotas. Permitir revocación desde Mi perfil aun cuando el servidor esté desactivado. Registrar únicamente metadatos de la operación.
- Los filtros y cursores se aplican sobre el conjunto visible. No enviar contenido documental, evidencia binaria, comentarios o material de referencia con licencia.

## Risks / Trade-offs

Un servicio externo puede conservar resultados ya entregados. Documentar este límite antes de autorizar. No confiar en instrucciones encontradas en los registros. Evitar que respuestas, excepciones o la bitácora divulguen datos de otros ámbitos. Configurar la URL pública y las claves fuera del repositorio. La prueba real con cada proveedor dependerá de la instalación y sus cuentas habilitadas.

## Migration Plan

Migrar las tablas de OAuth y conexiones, compilar el cliente y generar las claves en cada entorno antes de habilitarlo. Para retirar el acceso desactivar la integración y revocar las conexiones antes de revertir las tablas.

## Open Questions

Cada organización decide qué proveedores, categorías y usuarios pueden intervenir, y valida las condiciones de tratamiento de la información. La lectura de cuerpos y la escritura quedan fuera de esta fase.
