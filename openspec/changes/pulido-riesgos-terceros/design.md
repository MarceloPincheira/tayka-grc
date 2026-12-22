# Design

## Context

Se respetan los flujos de acciones, debida diligencia e intercambio de GRC-alcance-funcional.md y el contrato de vistas de Tayka-GRC-arquitectura.md. Los enlaces apuntan a registros con permisos y estados cambiantes.

## Goals / Non-Goals

Priorizar destinos exactos y resultados recuperables mediante los componentes de docs/sistema-diseno.md. Quedan fuera nuevas rutas, permisos, persistencia de búsquedas y datos de prueba en entornos de operación.

## Decisions

Resolver fragmentos contra los objetos disponibles. Usar el identificador del elemento ya validado para enfocar después del render. Mantener los filtros solo durante la navegación dentro de la misma lista. En Excel, usar el historial de la empresa que el servidor ya filtró por usuario y plantilla.

## Risks / Trade-offs

La carga parcial, la retirada de permisos o el cambio de versión pueden invalidar un destino. Mostrar un aviso genérico y mantener el acceso a la lista. Para OWASP A01, MITRE ATT&CK T1078 y CIS 6 se comprueba que los filtros solo reduzcan la información disponible. Para OWASP A08, T1565.001 y CIS 16 se prueba el rechazo de identificadores ausentes o malformados. El alcance de esta comprobación es la navegación. La autorización efectiva sigue en las políticas del servidor y su verificación de extremo a extremo queda sujeta a las pruebas integradas.

## Verificación

- Antes de implementar fallaron los cuatro casos nuevos de Vitest sobre selección de origen y filtros. Pest reprodujo la URL de entrega sin identificador en la bandeja.
- Después pasaron 20 pruebas de Vitest en `follow-up`, `priorities` y `risk`, y 35 pruebas de Pest en `Diligence` y `NoticeVisibilityTest` con 990 aserciones en una base aislada. También pasaron la comprobación de tipos, Pint y Larastan focalizado.
- Los recorridos de Playwright en `audit-risk`, `audit-delivery`, `risk` y `exchange` comprueban el foco y el retorno en la interfaz. Su ejecución integrada se registra por separado. La conservación de filtros se comprueba como regresión.
