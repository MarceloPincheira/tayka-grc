# Design

## Context

La política de capacitación ya distingue la consulta de una campaña del acceso personal a una asignación. La campaña registra asistencia, intentos con evidencia y el momento de aprobación.

## Goals / Non-Goals

**Goals**

Mantener el enlace HTML histórico y añadir una descarga PDF de una página con la misma política, criterios y trazabilidad.

**Non-Goals**

Quedan fuera la acreditación externa, la firma digital y una consulta pública de datos personales.

## Decisions

- Reunir ambas rutas en un controlador específico y una acción que vuelve a aplicar la política al descargar. Solo se aceptan los dos identificadores de la ruta. El servidor obtiene el resto de los datos.
- Exigir fecha de aprobación, evidencia de asistencia cuando proceda e intento aprobado de la misma campaña cuando haya nota mínima. La publicación posterior de nuevo material conserva los logros alcanzados.
- Renderizar HTML escapado con el motor de PDF existente sin recursos remotos ni scripts. La referencia CAP identifica la campaña y la asignación para el cotejo interno.
- Registrar emisiones correctas con el formato y los identificadores, sin copiar material ni respuestas en la bitácora.
- La huella de datos utiliza una representación JSON fija y versionada de referencia, participante, empresa, curso y fecha de aprobación. Se imprime en ambos formatos. El hash de los bytes finales se calcula después de renderizar y se registra en la bitácora de emisión. Las descargas anteriores sin hash quedan fuera de la verificación de archivo.
- En la ficha, una consulta privada valida de nuevo la autorización y los requisitos. Devuelve la huella de los datos actuales y, si recibe un SHA-256 del archivo local, solo indica si consta como PDF emitido para esa referencia. La validación depende de la conservación e integridad de la bitácora. No se envía el PDF al servidor.

## Risks / Trade-offs

- OWASP A01, MITRE ATT&CK T1078 y CIS 6. Probar acceso propio, ajeno, sin permiso, con relación vencida y con campaña incorrecta.
- OWASP A08, MITRE ATT&CK T1565 y CIS 16. Rechazar un estado de aprobación sin respaldo. El cotejo depende de la integridad del registro y no ofrece verificación criptográfica externa.
- OWASP A09 y CIS 8. Probar la emisión en bitácora. El documento refleja los nombres actuales al descargar y la fecha original de logro.
