## Context

El sistema registra controles y riesgos por alcance y conserva documentos privados. La incorporación de antecedentes incompletos exige distinguir identidad, declaración, evidencia revisada y resultado histórico. Los métodos de riesgo vigentes no se sustituyen.

## Goals / Non-Goals

Entregar un recorrido usable de consulta y revisión para grupos o empresas, sin cambiar las reglas de verificación. Este cambio no realiza concesiones automáticas, no envía información a terceros, no sustituye las versiones, ni escribe por MCP. Las oportunidades posteriores están en la propuesta.

## Decisions

- El grupo se administra fuera de la declaración y se propone al crear una nueva. Los contratos existentes se mantienen. Identidad del proveedor y uso del servicio tienen ciclos de vida distintos. Autorizar cada sociedad antes de aceptar el conjunto.
- El ciclo referencia riesgos existentes y conserva al cerrar los datos necesarios para reconstruir el informe. Solo las evaluaciones del período son aptas. El umbral orienta la decisión. Una recomendación de aceptar no constituye una aprobación.
- Una medida tiene definición común, pero las ejecuciones y el respaldo se vinculan por decisión de aplicabilidad. La revisión exige otro actor y se conserva el resultado aunque sea desfavorable.
- La tabla legal conserva los permisos del servidor y filtra localmente solo filas entregadas. El detalle lateral respeta foco, teclado y tema. Reutilizar estilos de tablas, insignias y botones.
- Cada transcripción se cifra y se asocia a la huella de la versión. La extracción local con Pandoc o Poppler recibe el documento por la entrada estándar. Se acotan salida, tiempo y memoria del proceso. Las correcciones añaden revisiones y la vista usa el renderizador de Markdown de Biblioteca.
- Para las exportaciones de Markdown se bloquea la versión y se compara el estado antes de guardar un ejemplar. La clave única incluye versión, formato, estado, etiqueta y vigencia. Se verifican la fuente y el archivo emitido en cada entrega. El ZIP se prepara en memoria.
- Autorización en el servidor antes de mostrar información, en cada modificación y al descargar. Transacción y bitácora sin incluir secretos ni cuerpos documentales.

## Risks / Trade-offs

La identificación de proveedores históricos queda pendiente cuando falta la razón social. No trasladar la visibilidad entre sociedades. Una evidencia caducada conserva el resultado histórico y bloquea nuevas verificaciones. Un archivo escaneado o con formato complejo requiere cotejo manual. La ejecución de conversores se limita por formato, recursos y tiempo. El análisis de componentes privados queda fuera de la consulta MCP.

## Migration Plan

Aplicar migraciones aditivas previa copia de seguridad y desplegar las herramientas locales de extracción junto con la aplicación. No sembrar registros ni reinterpretar las empresas anteriores. Validar primero en bases aisladas con usuarios de distinto alcance. Para retroceder, restaurar la aplicación previa y conservar las nuevas tablas hasta exportar el historial. No eliminar evidencia como parte de la reversión.

## Open Questions

Quedan por acordar el plazo de conservación y la eliminación de ejemplares históricos, el motor de OCR y los responsables de confirmar identidad legal y criterios corporativos de apetito.
