# Spec Delta

## Purpose

El lector permite aprovechar la ventana del navegador para consultar el documento conservando la ficha abierta.

## ADDED Requirements

### Requirement: Maximizar y restaurar el lector
Tayka GRC SHALL permitir maximizar y restaurar el diálogo de lectura desde su cabecera, junto a Cerrar, usando ratón, pantalla táctil o teclado.

#### Scenario: Leer con más espacio
- **WHEN** se pulsa Maximizar en un lector centrado de escritorio o móvil
- **THEN** el mismo diálogo ocupa el ancho y el alto disponibles y mantiene Restaurar y Cerrar visibles al desplazarse.
- **AND** al inicio de la ficha con la vista lista y el historial plegado, el documento queda a la vista. La vista compacta y el PDF ganan altura y la hoja conserva las medidas de la plantilla cuando cabe.

#### Scenario: Continuidad de la consulta
- **WHEN** se alterna el tamaño con el documento desplazado, el historial abierto o una corrección en curso
- **THEN** se conserva la versión, la zona de lectura, el estado del historial y cualquier cambio pendiente sin solicitar de nuevo el documento ni generar escrituras.
- **AND** Restaurar devuelve el tamaño centrado y respeta la elección previa entre vista compacta y ampliada.

#### Scenario: Cerrar y abrir
- **WHEN** se cierra el lector maximizado con Escape o Cerrar
- **THEN** se mantiene la protección de cambios pendientes y la próxima apertura es centrada.
- **AND** los formularios de creación y otros diálogos ajenos a la lectura conservan sus controles habituales.
