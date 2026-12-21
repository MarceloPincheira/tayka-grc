# Identidad del grupo y servicios de proveedores

## ADDED Requirements

### Requirement: Nombre corporativo independiente del alcance
El sistema SHALL permitir a quien administra la organización definir y actualizar el nombre del grupo desde Empresas, mostrarlo en la cobertura y sugerirlo para nuevas declaraciones. Cada declaración y certificado conserva su nombre, versión y perímetro.

#### Scenario: Nombre nuevo con una declaración previa
- **WHEN** se cambia el nombre corporativo tras emitir una declaración
- **THEN** la consulta actual y la próxima propuesta utilizan el nombre nuevo, se audita el cambio y la declaración anterior conserva el original.

#### Scenario: Instalación sin nombre corporativo
- **WHEN** todavía no se ha definido un nombre propio
- **THEN** se mantiene la referencia anterior a la última declaración o a la única empresa cuando corresponda, sin crear sociedades ni ampliar la certificación.

### Requirement: Identidad común del proveedor
El sistema SHALL distinguir razón social y nombre comercial en una ficha compartida, admitir la búsqueda por cualquiera de los dos nombres y conservar las referencias de las fichas anteriores sin deducir datos legales.

#### Scenario: Nombre anterior sin clasificar
- **WHEN** se consulta una ficha que solo tenía nombre
- **THEN** se conserva el nombre de origen, se indica que la razón social está pendiente y se pueden completar los datos sin duplicar la ficha ni perder contratos.

#### Scenario: Consulta y edición de una identidad común
- **WHEN** dos empresas utilizan servicios del mismo proveedor
- **THEN** ambas consultan la misma identidad, la búsqueda localiza su nombre legal o comercial y solo quien administra el inventario global puede cambiarla.

#### Scenario: Coincidencia de razón social al crear o corregir una ficha
- **WHEN** la razón social escrita al crear o editar coincide con la de otra ficha visible al ignorar mayúsculas y espacios sobrantes
- **THEN** se advierte qué otras fichas revisar sin fusionarlas ni impedir el guardado por este aviso, se conserva la regla de unicidad del nombre de origen y se excluyen la propia ficha, las razones sociales vacías, las coincidencias solo de marca y los registros sin permiso.

#### Scenario: Identidad del proveedor en responsabilidades e informes
- **WHEN** se actualiza la ficha de un proveedor
- **THEN** la matriz RACI identifica al proveedor con su nombre comercial y razón social disponibles y el Excel de contratos conserva el nombre de origen en Proveedor y añade ambos campos por separado, sin incluir registros de otra sociedad ni permitir su descarga sin autorización vigente.

### Requirement: Servicio utilizado por una o varias sociedades
El sistema SHALL permitir registrar un servicio del proveedor para una o más sociedades usuarias, con contratante opcional y sin exigir un contrato. Cada relación mantiene responsable por cargo, fechas, criticidad y evaluación independientes. La ficha resume los servicios visibles y permite revisar, actualizar y cerrar cada relación por separado.

#### Scenario: Contratante y usuarias diferentes
- **WHEN** una sociedad contrata un servicio para dos empresas usuarias
- **THEN** la ficha distingue a quien contrata de quienes lo usan y conserva un solo proveedor, sin generar contratos ficticios.

#### Scenario: Consulta por empresa usuaria
- **WHEN** se filtra la ficha por una empresa usuaria
- **THEN** la búsqueda de servicios, el detalle, los contadores y el historial incluyen solo los usos de esa empresa.

#### Scenario: Datos incompletos y cambios independientes
- **WHEN** se registra un uso sin contratante o evaluación y después se completa o cierra para una empresa
- **THEN** el dato desconocido queda pendiente, el fin conserva el historial y el cambio no afecta las otras relaciones ni modifica la criticidad según el resultado de la evaluación.

#### Scenario: Registro repetido o período incompatible
- **WHEN** se repite una sociedad en la solicitud, se superpone el mismo servicio para la misma empresa o el fin es anterior al inicio
- **THEN** se rechaza la operación completa sin crear relaciones parciales.

### Requirement: Autorización y trazabilidad del inventario compartido
El sistema SHALL comprobar los permisos vigentes en el servidor por empresa y recurso antes de consultar o cambiar relaciones y registrar en bitácora cada modificación con el actor autenticado.

#### Scenario: Acceso parcial
- **WHEN** una persona solo tiene acceso de lectura al inventario de una sociedad usuaria
- **THEN** puede consultar sus servicios incluso sin contrato y no recibe datos, identificadores ni totales de otras sociedades ni puede modificar el inventario.

#### Scenario: Alta por varias sociedades sin permiso suficiente
- **WHEN** alguna empresa del alta está fuera del ámbito de gestión permitido o la identidad del proveedor no es visible
- **THEN** se rechaza toda la operación y las relaciones existentes quedan intactas.

#### Scenario: Contratante fuera del alcance
- **WHEN** la empresa usuaria es administrable pero la contratante no es visible
- **THEN** su campo queda restringido sin exponer su identidad y se conserva al editar la relación de la usuaria.
