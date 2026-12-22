# Design

## Context

La aplicación combina módulos Laravel, PostgreSQL, Inertia y Vue. Hoy la bandeja mide lectura, el buscador corta resultados por origen y la lista de evidencias filtra antes de agrupar. El panel ya preserva denominadores corporativos. Las decisiones de control por sociedad y período, las políticas de documentos y los permisos por registro siguen siendo las fuentes de verdad.

## Goals / Non-Goals

Una vista puede combinar información de varios módulos sin adquirir permisos sobre ellos. Cada acción debe poder explicarse desde el registro de origen y desde la bitácora. La incorporación de un SGSI debe funcionar manualmente aun sin asistente. Se excluyen la fase 8, el envío obligatorio a un servicio de IA, el despliegue de un modelo, la firma electrónica externa y la sustitución de los flujos de aprobación existentes.

## Decisions

1. **Trabajo diario.** Construir proyecciones de lectura en Workspace sobre tareas abiertas y asignaciones vigentes. Separar el estado de lectura de los avisos evita sincronizar dos estados de resolución. Calcular fechas de negocio en el servidor y transmitir fechas civiles. La agenda y el calendario comparten registros. El inicio conserva el panel ejecutivo y el acceso a la bandeja.
2. **Localización y escala.** Aplicar las restricciones por recurso antes de filtrar y paginar en el servidor. Orden estable por relevancia y claves de origen. Los totales de evidencia se calculan sobre el lote autorizado y la navegación sobre los resultados visibles. Las proyecciones corporativas oficiales conservan su propio denominador. Una vista parcial se identifica como tal. Las preferencias se separan por usuario, módulo y contexto y se vuelven a validar al recuperar.
3. **Interfaz.** Reutilizar componentes de Design, variables de tema y patrones de foco del sistema de diseño. Acciones textuales junto al registro, detalle progresivo y estados vacíos con alternativa. Comprobar teclado, contraste y pantallas estrechas. Las rutas directas pasan por la misma autorización.
4. **Asistencia local.** Proceso de transporte MCP por stdio con conexión saliente al servicio Laravel autorizado. Reutilizar el consentimiento individual, vigencia y revocación del conector. Guardar credenciales en el gestor del sistema. El proceso carece de acceso directo a PostgreSQL. El cliente puede transmitir contexto al proveedor del modelo. Mostrar esta condición antes de consentir. Distinguir lectura de datos, envío de contenido, propuesta y ejecución por operación. Mantener el transporte remoto de consulta sin ampliar concesiones existentes.
5. **Incorporación.** Aislar originales por lote. Procesar con trabajos acotados y reautorizados. Conservar huella, localizador, procedencia y plantilla de extracción versionada. Simular diferencias contra el estado vigente. La confirmación invoca las acciones de negocio con comprobación de versión e idempotencia. Las correcciones compensan únicamente efectos propios todavía reversibles. Un archivo o instrucción del documento jamás concede capacidades.
6. **Revisión documental.** Agrupar representaciones por versión. Asociar cambios y comentarios a fragmentos de la representación revisada. Conservar originales firmados y marcar incertidumbre de conversión. Separar avisos generales exigidos, tareas de lectura dirigidas y aprobaciones. Recalcular impacto antes de decidir sobre la eficacia.
7. **Operación y dirección.** Proyectar relaciones autorizadas desde vínculos de dominio. Las decisiones, revisiones independientes e hitos conservan actor y cargo históricos. Los cortes de auditoría conservan origen, fecha y versión. Generar informes desde un corte explícito con nueva comprobación al descargar. El oficial decide los escalamientos.
8. **Nuevos módulos de la fase 7.** Aislar continuidad, capacitación, cambios y privacidad por capacidad con modelos y políticas propias. Reutilizar sociedades, cargos, acciones, expedientes y controles mediante referencias validadas. Evitar duplicar datos de titulares o vincular ejercicios como incidentes reales.

## Risks / Trade-offs

- Un conjunto de resultados grande puede agotar memoria. Paginar en origen, medir consultas y probar coincidencias posteriores al primer centenar.
- El desfase de permisos entre propuesta y ejecución puede exponer información. Revalidar en lectura, confirmación, trabajo y descarga. No conservar contenidos sensibles en bitácora.
- Una transcripción imperfecta puede cambiar el significado. Conservar el original, marcar extracción incompleta y exigir revisión humana.
- Un corte puede contener datos que después se restringen. Revisar permisos al generar y descargar y señalar omisiones sin revelar elementos ocultos.

## Migration Plan

Desplegar por capacidad tras completar sus pruebas. Los primeros ajustes se apoyan en los registros existentes. Introducir nuevas tablas y relaciones de forma aditiva y dejar los permisos nuevos inactivos hasta su concesión. Ensayar migraciones y restauración en bases aisladas antes de publicar. Ante una regresión retirar la entrada afectada, detener sus trabajos y volver a la versión anterior compatible conservando originales, consentimientos y bitácora.

## Open Questions

Quedan por decidir los sistemas operativos que recibirán instaladores firmados, los idiomas de OCR, los plazos de conservación por clasificación, la infraestructura para generar PDF y los umbrales institucionales de aprobación. Ninguna de estas decisiones habilita por defecto una transferencia de datos.
