## Context

Hay un SGSI por instalación. El nombre del grupo existe independientemente de su declaración formal de alcance. Las empresas concretas determinan permisos, revisiones, responsables y la trazabilidad de evidencias y documentos.

## Goals / Non-Goals

Hacer explícita la opción de trabajar como grupo en lugar de inferirla del nombre o del número de empresas. Mantener la validez de las publicaciones y los registros previos. Quedan fuera cambios de certificación, reasignaciones masivas y cambios de los archivos o textos aportados por usuarios.

## Decisions

- Añadir una empresa de registro opcional a la identidad corporativa. Un valor presente indica que todas las empresas participan del SGSI de grupo. Se configura una sola vez en Empresas. Verificar los permisos, la empresa, la revisión de edición y registrar el cambio. El nombre común se comparte con las vistas de la sesión y la empresa de registro solo donde hace falta.
- En una consulta consolidada mostrar el nombre del grupo sin pedir empresa. Los enlaces específicos siguen identificando su alcance y permiten volver a la vista general. Para una actuación por filial se identifica la empresa real y se mantiene el control de permisos. No se agregan automáticamente sociedades a una declaración.
- Para un documento nuevo en modo común, resolver la empresa de registro en servidor. En nuevas versiones de documentos existentes conservar la empresa original. Guardar el nombre de grupo de cada versión común. Usarlo en presentación, vistas y exportación sin modificar originales, emisiones anteriores ni la autorización de lectores. La distribución sigue siendo una decisión explícita.
- La configuración pregunta por la empresa que administra los documentos nuevos y explica su efecto en los permisos y la revisión. El resumen la identifica por separado del grupo. Solo la declaración de alcance establece qué sociedades están incluidas en cada versión. Empresas remite a esa declaración sin duplicar la lista ni modificarla.

## Risks / Trade-offs

Una consulta con permisos parciales solo abarca los datos autorizados. Un alta de empresa no acredita su cobertura formal. La empresa de registro mantiene sus reglas de revisión y requiere una selección explícita si existen varias. La migración de documentos históricos y la gestión de varios grupos independientes en una instalación quedan abiertas.

## Verification

Se comprobaron en bases aisladas el modo inicial, la activación, la edición, el retorno a la gestión por empresa y el historial de versiones. Las pruebas iniciales reprodujeron la falta de configuración, de custodia automática y de identidad de grupo al presentar los documentos. Al aclarar la administración documental se comprobó primero el fallo de la pregunta, el acceso al alcance, la falta de declaración, el botón recortado, la plantilla sin marcador y la regla de revisión. La comprobación conjunta de la plantilla personalizada en el navegador es una regresión posterior.

| Riesgo | Evidencia y alcance | Pendiente |
| --- | --- | --- |
| Acceso indebido. OWASP A01, MITRE ATT&CK T1078, CIS 6 | `CorporateServicesTest` comprueba la autorización, una revisión obsoleta y el acceso a la declaración según permiso global. `SharedSgsiDocumentTest` cubre la creación sin permiso y la empresa impuesta por el cliente. `DocumentReviewTest` reserva la identificación de la empresa de la regla a su editor. | Revisar los permisos reales de la empresa elegida antes de activar el modo común. |
| Cambios en la identidad documental. OWASP A04, MITRE ATT&CK T1565.001, CIS 3 y 8 | `SharedSgsiDocumentTest` comprueba identidad persistida, manifiesto, originales y emisiones históricas. `biblioteca-grupo.spec.ts` comprueba la identidad de cada versión al cambiar de administradora y una cabecera personalizada. | El contenido de archivos originales y sus referencias internas requieren revisión de sus autores. |
| Confusión entre directorio, alcance y certificación | `shared-sgsi.test.ts` y `sgsi-comun.spec.ts` cubren declaraciones completas, ausentes y parciales. También se comprobó la configuración con teclado, en escritorio y en móvil. | Cada organización registra sus sociedades y valida los datos de certificación. |
