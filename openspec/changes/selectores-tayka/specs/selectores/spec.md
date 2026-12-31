## Purpose

Dar una experiencia uniforme de selección y búsqueda en todos los módulos de Tayka GRC, tanto en escritorio como en móvil.

## ADDED Requirements

### Requirement: Menú de selección única de Tayka GRC

El GRC SHALL presentar los desplegables de selección única de toda la web con un panel propio de la apariencia activa, buscador, indicador de apertura y una marca que distinga la opción elegida además del color.

#### Scenario: Abrir desde cualquier módulo

- **WHEN** se pulsa un selector habilitado en un filtro, formulario, diálogo o barra de herramientas
- **THEN** se muestra un único panel de Tayka GRC junto al campo, dentro de la pantalla, con filas pulsables completas y textos largos legibles
- **AND** se conservan el orden, los grupos y la opción seleccionada

#### Scenario: Buscar y elegir

- **WHEN** se escribe en el buscador
- **THEN** se filtran las etiquetas sin distinguir mayúsculas ni tildes y se indica cuando no hay resultados
- **AND** pulsar o tocar cualquier punto de una fila habilitada elige solo ese valor, cierra el panel y limpia la búsqueda

### Requirement: Conservar el comportamiento del formulario

La selección SHALL respetar valores y tipos, cambios de opciones, etiquetas, validación, estados deshabilitados y acciones del campo original.

#### Scenario: Confirmar una opción

- **WHEN** se confirma una opción diferente
- **THEN** se actualiza el campo una vez y se ejecuta su comportamiento habitual, incluidos filtros y campos dependientes
- **AND** volver a elegir el mismo valor no genera cambios

#### Scenario: Opciones restringidas

- **WHEN** hay un campo o una opción inhabilitados o se actualiza el catálogo
- **THEN** solo se pueden elegir las opciones visibles y habilitadas en el catálogo vigente
- **AND** se muestran las etiquetas como texto

### Requirement: Interacción accesible

Los selectores SHALL funcionar con teclado, ratón y tacto, mantener el foco predecible y exponer el estado de la lista y sus opciones a tecnologías de asistencia.

#### Scenario: Elegir por teclado

- **WHEN** se abre con Intro o Espacio y se navega con flechas
- **THEN** se identifica la opción activa, se omiten las deshabilitadas y se confirma con Intro sin enviar el formulario

#### Scenario: Cancelar o salir

- **WHEN** se pulsa Escape en el panel dentro de un diálogo
- **THEN** se conserva el valor y se devuelve el foco al selector con el diálogo abierto
- **AND** Tab permite continuar con el formulario y un clic fuera o cambiar de página descarta la búsqueda sin aplicar cambios
