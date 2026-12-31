## Purpose

Buscar registros y volver a consultas recientes desde la cabecera sin perder el contexto actual del GRC.

## ADDED Requirements

### Requirement: Apertura y navegación

El buscador SHALL desplegar un panel anclado al campo al recibir el foco por toque, clic, Ctrl K o ⌘ K sin interferir con otros campos ni diálogos.

#### Scenario: Entrada en móvil y escritorio
- **WHEN** el campo se enfoca sin texto
- **THEN** muestra búsquedas recientes o una orientación útil si aún no hay búsquedas y se adapta al espacio sobre el teclado
- **AND** conserva el atajo visible en escritorio, las flechas, Escape para cerrar y devolver el foco y el cierre al pulsar fuera o navegar

### Requirement: Historial de pestaña

La aplicación SHALL recordar hasta cinco consultas confirmadas en la pestaña de la cuenta y sesión actuales, con las más recientes primero.

#### Scenario: Confirmar, repetir o borrar
- **WHEN** se envía y se abre una búsqueda válida o se abre un registro sugerido
- **THEN** la consulta se recuerda una sola vez ignorando espacios exteriores y mayúsculas, se puede reutilizar y borrar
- **AND** no se guardan fragmentos al teclear ni los resultados, ni se reutiliza el historial al cambiar de sesión o cuenta
- **AND** el buscador funciona si el almacenamiento de sesión está bloqueado

### Requirement: Sugerencias con autorización vigente

El servidor SHALL aceptar POST /buscar/sugerencias con q entre 2 y 100 caracteres, con los controles de sesión, segundo factor y visibilidad de la búsqueda completa y sin almacenar los términos en la bitácora.

#### Scenario: Solicitudes válidas y denegaciones
- **WHEN** el actor consulta registros
- **THEN** recibe JSON privado sin caché con results de hasta cinco registros en el mismo orden que la búsqueda completa y solo label, name, company y url por fila
- **AND** una identidad inyectada no altera el actor, un ámbito ajeno o vencido no revela registros y no se admiten sesiones inválidas ni términos inválidos

### Requirement: Coincidencias progresivas

La cabecera SHALL mostrar secciones locales al instante y solicitar registros al dejar de escribir 300 ms a partir de dos caracteres, sin navegar.

#### Scenario: Cambiar el texto durante una consulta
- **WHEN** se reemplaza o borra el término o se cierra el panel
- **THEN** se cancelan las peticiones obsoletas y sus resultados no reaparecen
- **AND** se distinguen carga, ausencia de resultados y fallo, conservando la opción de búsqueda completa mediante Intro o botón
- **AND** los resultados vigentes abren sus destinos y la sección sugerida sigue siendo el primer destino de las flechas
