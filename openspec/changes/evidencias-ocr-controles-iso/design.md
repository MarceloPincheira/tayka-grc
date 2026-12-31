## Context

La versión de evidencia depende de una solicitud y de una decisión de control con edición. El permiso para consultar una solicitud puede ser más amplio que el de leer sus archivos. La biblioteca tiene otro ciclo de vida.

## Goals / Non-Goals

Aplicar OCR y búsqueda a adjuntos privados del Anexo A. Conservar la asociación canónica existente por solicitud y distinguir cada versión y período. Sin crear vínculos directos con procesos ni duplicar originales ni automatizar aprobaciones.

## Decisions

- Procesar tras confirmar la versión mediante trabajos idempotentes que revalidan al actor y la huella. Extraer texto directamente de PDF, TXT, CSV, DOCX y XLSX. Usar Tesseract local para JPG y PNG y para páginas escaneadas de PDF mixtos. Aplicar límites de tiempo, páginas, resolución y tamaño. Cifrar los resultados y dejar trazabilidad de revisiones y errores sin contenido sensible.
- Preparar por lotes las versiones anteriores a la activación mediante una orden explícita de un operador autorizado. Mostrar al revisor el original y las páginas extraídas. La verificación humana de la transcripción y el estado de cumplimiento son independientes.
- Aplicar permisos de archivo y vigencia antes de recuperar y puntuar un pasaje, y repetir la comprobación antes de su entrega. Una fila por versión con referencia a página o unidad, período y estado. Distinguir el resultado de la solicitud general. Utilizar los identificadores del sistema como nombre estable del archivo cuando no se conserva su nombre original.
- Guardar por titular consultas de evidencias y su referencia inicial cifrada para comparar conjuntos completos. Filtrar la referencia con autorizaciones actuales antes de calcular diferencias. La comparación identifica altas, cambios y bajas de coincidencia sin revelar bajas de permiso. Evitar guardar fragmentos en la referencia.

## Risks / Trade-offs

El OCR puede leer mal una captura. Mostrar el origen, permitir revisar y volver a procesar. Si falla la lectura de una versión, conservar la última transcripción válida de la misma huella. Mantener disponibilidad de carga y consulta del resto del sistema.
