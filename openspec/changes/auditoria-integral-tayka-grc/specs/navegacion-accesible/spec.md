# Spec Delta

## Purpose

Permite a cada perfil llegar a sus tareas desde pantallas estrechas o utilizando exclusivamente el teclado.

## ADDED Requirements

### Requirement: Control del foco
El sistema SHALL permitir saltar al contenido principal y recorrer el menú sin alcanzar controles ocultos.

#### Scenario: Menú móvil
- **WHEN** una persona abre la navegación con el teclado y pulsa Escape
- **THEN** el menú se cierra, el foco vuelve al activador y el contenido queda operable.

#### Scenario: Entrada directa
- **WHEN** el usuario activa el enlace para omitir la navegación
- **THEN** el foco pasa al contenido principal.

### Requirement: Uso en pantallas estrechas
El sistema SHALL preservar etiquetas, acciones y lectura del contenido sin desplazamiento horizontal de la página.

#### Scenario: Recorrido del perfil
- **WHEN** una persona abre el panel y se dirige a una tarea desde el teléfono
- **THEN** puede leer y operar la vista, con desplazamiento interno en tablas anchas.
