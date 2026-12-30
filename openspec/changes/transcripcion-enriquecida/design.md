# Design

## Context

El alcance funcional 22 y la arquitectura de versiones privadas exigen mantener el original verificable. El Markdown de intercambio pierde la geometría de tablas. La ficha también oculta la disponibilidad de la lectura.

## Goals / Non-Goals

Reutilizar el editor y las plantillas. Priorizar significado, legibilidad y contenido frente a la copia exacta de fuentes, colores, logos de terceros o paginación. Quedan fuera el OCR y la ejecución de campos externos.

## Decisions

- Convertir OOXML localmente a nodos validados. Separar las franjas originales. Usar Markdown como descarga y alternativa compatible con revisiones anteriores.
- Cifrar el cuerpo enriquecido de cada nueva revisión. Mantener intactas las revisiones previas. Componer la hoja con el diseño del tipo documental y datos reales de versión. La nueva versión utiliza el flujo de borrador habitual.
- Distinguir disponibilidad en el listado con etiquetas, filtro y una acción primaria por título. Usar la versión mostrada en cada fila. Reservar la ficha para la gestión.

## Risks / Trade-offs

Comprobar permisos e integridad, restringir tamaños y esquemas, evitar referencias externas y auditar sin contenido (OWASP A01 y A03, MITRE ATT&CK T1078 y T1190, CIS 6, 8 y 16). Frente a una estructura no soportada conservar el texto y avisar de las limitaciones. Las plantillas pueden cambiar la presentación sin modificar la fuente.
