## Purpose

Permitir operar los formularios del GRC con toque y teclado en pantallas estrechas, preservando contexto y foco.

## ADDED Requirements

### Requirement: Lectura de solicitudes en móvil

El GRC SHALL mantener alineados cabecera, resumen, archivo y fecha en el panel de solicitud, sin desplazamiento o rebote lateral del cuerpo, conservando el desplazamiento vertical y el zoom.

#### Scenario: Formulario con espacio limitado
- **WHEN** se abre una solicitud pendiente en un ancho de 320 a 430 píxeles CSS con texto normal o ampliado
- **THEN** fecha y archivo respetan ambos márgenes incluso con un nombre largo y se puede llegar al botón de envío verticalmente
- **AND** el contador permanece entero, los botones de avance y retroceso son visibles y el cambio de solicitud conserva la navegación
- **AND** la fecha de seguimiento sigue dentro del formulario y mantiene el selector nativo

### Requirement: Controles táctiles

El sistema SHALL ampliar a un mínimo de 48 por 48 píxeles CSS los botones TButton, los controles principales de cabecera, las opciones de selección y campos TField para puntero táctil sin perder la densidad de escritorio con ratón.

#### Scenario: Navegación con toque
- **WHEN** se usa la cabecera, un selector o una solicitud en un teléfono con texto ampliado
- **THEN** los objetivos se pueden pulsar por todo el bloque, no se solapan ni obligan a desplazar la vista lateralmente

### Requirement: Borrado accesible

El sistema SHALL ofrecer borrado explícito en búsquedas TField y en el filtro del selector simple, manteniendo foco y selección.

#### Scenario: Limpiar texto sin cambiar otros filtros
- **WHEN** se borra un texto editable y no vacío mediante toque o teclado
- **THEN** se actualizan los resultados y el foco regresa al campo sin enviar el formulario, cerrar el selector o cambiar otros valores
- **AND** desaparece la acción al vaciar el campo y no se ofrece en campos bloqueados

### Requirement: Espera estable

El botón compartido SHALL indicar la operación en curso sin desplazar las acciones contiguas ni permitir un segundo envío.

#### Scenario: Guardado sin icono inicial
- **WHEN** un botón solo de texto pasa a ocupado
- **THEN** mantiene ancho, posición, nombre y una señal visible también con movimiento reducido
- **AND** informa su estado ocupado y bloquea la activación hasta finalizar
