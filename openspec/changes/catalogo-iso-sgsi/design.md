# Design

## Context

Ver proposal.md. La instalación conserva una identidad de control y sus ediciones. Las decisiones actuales seleccionan una edición por alcance. El catálogo original no dispone de un repositorio de referencia de páginas y orientación extensa.

## Goals / Non-Goals

Permitir una instalación local reproducible sin introducir un segundo conjunto de controles por las guías. No incorporar el documento general de directivas ISO sobre el Anexo SL, ausente de los dos PDF entregados. No decidir aplicabilidad ni cumplimiento.

## Decisions

- Identificar los requisitos por cláusula terminal y los controles mediante el prefijo A. Mantener los títulos intermedios como contexto de la cláusula, evitando evaluar dos veces un mismo requisito.
- Ejecutar la extracción sobre fuentes locales verificadas. La carga por consola contrasta origen y contenido, evita subidas de archivos por navegador y conserva texto completo fuera de Git. Las páginas son posiciones físicas en cada PDF.
- Extender las ediciones con referencias de lectura bajo demanda. Reservar el catálogo global a gestores y aplicar la autorización de la celda a la lectura puntual. Entregar texto plano y comprobar de nuevo la autorización en el servidor.

## Risks / Trade-offs

- Columnas de tablas, ligaduras y encabezados → extraer por posición y cotejar los 93 códigos, campos y rangos con las fuentes.
- Documentos autorizados para uso limitado → datos locales protegidos, pruebas con ejemplos inventados y bitácora sin textos.
- Código manual preexistente → rechazar conflictos y conservar intacta la edición usada para evaluar.

## Migration Plan

Aplicar la migración aditiva, comprobar el lote en seco y confirmar la instalación transaccional. Verificar una segunda carga y los conteos. Ante conflicto, conservar los datos de origen y resolver el catálogo antes de reintentar. Una reversión de aplicación debe conservar ediciones y referencias asociadas a decisiones.
