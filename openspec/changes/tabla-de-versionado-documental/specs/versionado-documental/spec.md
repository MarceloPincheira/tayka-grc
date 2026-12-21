# Spec Delta

## Purpose

Identificar la responsabilidad, aprobación y clasificación de cada versión de un documento con plantilla desde la primera página.

## ADDED Requirements

### Requirement: Tabla automática al comienzo del documento
Tayka GRC SHALL incluir una sola tabla de control de versiones bajo el título y antes del contenido en los modelos iniciales y personalizados, incluso los existentes.

#### Scenario: Diseñar y redactar
- **WHEN** se diseña o previsualiza una plantilla
- **THEN** se muestra una fila de referencia con Versión, Elaboró, Aprobó, Fecha de aprobación y Clasificación de la información, sin atribuir una aprobación
- **AND** al redactar se anticipan la nueva versión, su autor y clasificación, sin editar la tabla como parte del cuerpo.

#### Scenario: Leer y exportar con fidelidad
- **WHEN** una persona autorizada consulta el documento o genera su PDF, Word o Markdown con plantilla
- **THEN** ve la versión consultada primero y las publicaciones anteriores del mismo documento en orden descendente, sin borradores ajenos, comentarios, versiones posteriores ni datos de otros documentos
- **AND** la tabla se mantiene legible con nombres largos y valores especiales, la fuente original y las emisiones ya guardadas permanecen intactas y se considera la tabla en la huella de las nuevas copias.

#### Scenario: Comparar versiones en escritorio y móvil
- **WHEN** se consulta la hoja en el panel lateral de escritorio
- **THEN** se pueden comparar las versiones en filas con cinco columnas
- **AND** en pantallas pequeñas las etiquetas quedan junto a los valores de cada versión sin desbordar el panel.

### Requirement: Trazabilidad y clasificación por versión
Tayka GRC SHALL resolver en el servidor la autoría y la aprobación de cada versión, y conservar la clasificación seleccionada al guardarla.

#### Scenario: Distinguir elaboración, observación, aprobación y publicación
- **WHEN** se muestra una versión
- **THEN** el elaborador es el usuario que creó esa versión, y el aprobador y fecha provienen exclusivamente de una decisión de aprobación, aunque la publicación sea posterior
- **AND** el borrador, la revisión y las observaciones muestran aprobación pendiente. La nueva versión no hereda una aprobación previa.
- **AND** la lectura abierta se actualiza al aprobar sin tener que cerrar la ficha.

#### Scenario: Clasificar una versión
- **WHEN** se crea un documento con plantilla o una nueva versión
- **THEN** se permite elegir Pública, Interna, Confidencial o Restringida, o dejar Sin clasificar, con la selección anterior como sugerencia modificable
- **AND** los datos históricos ausentes se indican sin inventarlos y una nueva clasificación no modifica las versiones previas ni concede permisos.

#### Scenario: Evitar etiquetas contradictorias de fábrica
- **WHEN** el autor parte de un modelo inicial sin personalizar o el OSI crea una plantilla en blanco
- **THEN** el pie propuesto conserva la paginación sin asignar un nivel fijo de información
- **AND** se mantienen los pies configurados por los usuarios y las revisiones vinculadas a versiones anteriores.

#### Scenario: Proteger la tabla
- **WHEN** se envían clasificaciones inválidas o datos de autoría, historial o aprobación manipulados
- **THEN** se rechaza la entrada sin reservar una versión, y el acceso a la lectura y exportación se mantiene limitado por la política del documento.

#### Scenario: Validar la separación de responsabilidades en la suite completa
- **WHEN** los recorridos de plantillas y versionado se ejecutan junto con el resto de las pruebas de escritorio y móvil y se superan los 112 accesos de oficial
- **THEN** las pruebas continúan con códigos de un solo uso de otras cuentas de prueba, sin consumir los del revisor independiente ni los del titular reservado.
