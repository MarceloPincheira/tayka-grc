## Purpose

Cada versión puede conservar su vigencia hasta una fecha determinada o hasta que otra decisión la retire. El plazo individual de lectura se gestiona por separado.

## ADDED Requirements

### Requirement: Vigencia documental abierta
Tayka GRC SHALL admitir una fecha final opcional por versión de biblioteca, para contenido editado y archivos adjuntos, sin cambiar fechas existentes ni la obligatoriedad de la fecha inicial.

#### Scenario: Alta y nueva versión
- **WHEN** se deja vacío «Vigente hasta (opcional)» o se omite la fecha final al guardar
- **THEN** el borrador guarda un valor nulo, sin una fecha artificial, y puede pasar por revisión, aprobación y publicación.
- **AND** una fecha informada debe tener formato válido y no ser anterior al inicio ni al día de registro. La falta de inicio se rechaza.

#### Scenario: Acceso y sustitución
- **WHEN** una versión sin vencimiento se publica
- **THEN** el acceso requiere publicación efectiva, vigencia iniciada, integridad y permisos actuales. Se admiten lecturas dentro del período válido sin límite final de calendario.
- **AND** la sustitución efectiva o el retiro ponen fin a la vigencia. Los permisos revocados se respetan. Las versiones con fecha final siguen venciendo como antes.

#### Scenario: Consulta y emisión
- **WHEN** se consulta, revisa o exporta una versión sin fecha final
- **THEN** sus fechas se muestran con la indicación «Sin vencimiento» y se conserva la fecha inicial donde corresponda. Se reconoce el cambio de vigencia entre versiones.
- **AND** las consultas por período consideran el extremo abierto, no se generan avisos de vencimiento por una fecha ausente y se conserva la identificación unívoca de cada emisión y su huella.

### Requirement: Plazo y destinatarios de lectura
Tayka GRC SHALL distinguir en el formulario el plazo para confirmar la lectura de la vigencia del documento y explicar la selección de destinatarios.

#### Scenario: Plazo individual
- **WHEN** se configura la confirmación obligatoria
- **THEN** la ayuda explica que el plazo cuenta días corridos desde que la versión resulta exigible para cada persona, según publicación, inicio de vigencia, acceso y pertenencia al grupo obligado. Se conserva el cálculo actual.

#### Scenario: Filtros acumulativos
- **WHEN** se seleccionan o retiran filtros de empresa, área o cargo
- **THEN** un resumen legible identifica la combinación aplicable. Deben cumplirse todos los filtros seleccionados y, al retirarlos todos, la confirmación alcanza a todas las personas con acceso.
- **AND** los filtros de confirmación no otorgan acceso ni cambian las reglas de avisos.

### Requirement: Creación guiada del documento
Tayka GRC SHALL presentar decisiones de creación y edición en secciones identificables con ayuda contextual en español.

#### Scenario: Primera visita al formulario
- **WHEN** se crea un documento
- **THEN** se distingue la identificación del documento, la elección de redactar o adjuntar un archivo, su vigencia y, cuando corresponda, el acceso y la confirmación de lectura.
- **AND** la persona entiende antes de guardar que se crea un borrador pendiente de revisión. Al elegir solo aviso desaparecen los controles exclusivos de confirmación.
