## Context

Las sugerencias y la lista completa consultan las mismas fuentes. Los clientes web solo reciben campos públicos ya filtrados. Las versiones legibles y los permisos varían entre personas.

## Goals / Non-Goals

Aportar resultados por significado para consultas naturales en español con el buscador actual y mantener la búsqueda por texto como respaldo. Se excluyen respuestas generadas, servicios de IA externos, OCR y cambios en la autorización.

## Decisions

- Usar un modelo multilingüe de similitud de oraciones en ONNX cuantizado sobre CPU en una red interna de Docker. Verificar huellas y versión durante la construcción. Restringir los recursos de inferencia, evitar registros de consultas y conservar solo vectores temporales en memoria por huella. Desplegar sin puertos públicos.
- Obtener primero los nombres de registros y los pasajes autorizados. Comparar la consulta con títulos y fragmentos cortos con solapamiento mediante coseno de vectores normalizados. Validar el número y rango de las puntuaciones. El motor no puede elegir destinos ni devolver contenido visible.
- Mantener candidatos de texto y código primero, deduplicar por registro y empresa y ordenar antes de paginar. Indicar «Por significado» con texto visible y mostrar un pasaje literal en documentos. Conservar la ruta autenticada, el teclado y el tamaño móvil.
- Ante consulta demasiado breve, identificador, indisponibilidad o baja confianza, conservar la búsqueda de texto. Permitir la desactivación operativa y la preparación anticipada. Los servicios locales solo reciben texto necesario. No se cachean permisos ni respuestas por usuario.

## Risks / Trade-offs

Una semejanza no demuestra cumplimiento. Calibrar con casos positivos y negativos del GRC. El primer procesamiento de una colección es costoso y exige límites y reutilización de vectores. Verificar con y sin el servicio antes de activar.
