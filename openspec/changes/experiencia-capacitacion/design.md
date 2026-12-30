## Context

Se mantiene el módulo de capacitación y su política de acceso. Su registro genérico comparte estructura con otras capacidades. Las tareas del participante y de quien gestiona un curso tienen objetivos y permisos distintos.

## Goals / Non-Goals

Exponer las acciones relevantes por persona, reducir el recorrido y facilitar la corrección de errores. Se conservan las reglas de certificación, el carácter opcional de la lectura y el consentimiento para el asistente.

## Decisions

- Dar a la página de capacitación una estructura propia con los componentes del sistema de diseño. Conservar la navegación, las URL de las fichas y los formularios de acciones existentes.
- Filtrar las campañas en el servidor con la consulta visible y preservar la búsqueda en los enlaces. El estado personal procede solo de inscripciones propias vigentes.
- Separar la creación en tres pasos de un único formulario. El paso de revisión hace explícitos los destinatarios y requisitos. El servidor conserva la decisión definitiva al publicar.
- Mostrar el avance de preguntas como recuento de respuestas, sin inferir aprobación a partir de ese número. Separar la ficha de estudio del seguimiento y mantener accesibles los documentos anteriores únicamente a quien corresponda.

## Risks / Trade-offs

Los datos del formulario permanecen en memoria al retroceder, no se guarda un borrador persistente. Una actualización de nómina entre revisión y envío podría modificar la convocatoria final. La interfaz debe explicar el alcance del recuento y la autoridad del servidor.
