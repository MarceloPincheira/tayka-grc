## Context

La búsqueda general y las sugerencias comparten fuentes y orden. Los originales privados requieren autorización en la biblioteca. Los permisos de consulta de una ficha y de lectura de un archivo pueden diferir.

## Goals / Non-Goals

Aprovechar los permisos actuales, devolver pasajes breves y reconocer consultas de continuidad. Se excluyen OCR, formatos Word binarios antiguos, adjuntos de evidencias, análisis semántico externo y cualquier ampliación de permisos.

## Decisions

- Partir de la última versión confirmada y legible por documento según la política de archivo y las vistas vigentes. Respetar la versión publicada de los lectores y los borradores autorizados de los gestores. La ruta vuelve a comprobar permisos.
- Reusar la verificación de archivos y los conversores aislados. Derivar texto en memoria con caché cifrada de vida limitada por versión y huella. Preparación anticipada mediante comando local y recuperación bajo demanda. Leer la última transcripción compatible con la huella sin cachear permisos.
- Normalizar términos y aplicar familias de sinónimos acotadas. Combinar identificadores y relevancia con las fuentes SQL antes de filtrar y paginar. Solo los documentos añaden estado y fragmentos estructurados a las sugerencias. Renderizar texto escapado en Vue.
- Mantener la confidencialidad de la bitácora, las rutas y los atajos. Usar ejemplos sintéticos en todas las pruebas.

## Risks / Trade-offs

La extracción en frío consume tiempo. Preparar la caché de instalaciones existentes y medir tiempos sin registrar texto. Observar el coste de bibliotecas grandes antes de introducir un índice permanente. Una equivalencia entre continuidad y recuperación no supone que un documento acredite el cumplimiento del otro.
