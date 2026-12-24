## ADDED Requirements

### Requirement: Listado unificado de Activos
El sistema SHALL mostrar activos registrados y personas con asignaciones vigentes en la misma lista de Activos, sin duplicar las fichas en el catálogo.

#### Scenario: Consulta unificada
- **WHEN** un oficial abre Activos
- **THEN** los activos registrados y los de tipo Persona aparecen en la misma sección y comparten búsqueda, orden y filtro de empresa
- **AND** el enlace de una persona abre su ficha en Organización, donde se mantiene la nómina
- **AND** las filas de personas quedan fuera de las acciones de edición y selección por lotes de activos registrados

#### Scenario: Cargos y empresas simultáneos
- **WHEN** una persona ejerce varios cargos o funciones vigentes en una o varias empresas
- **THEN** aparece una vez por empresa con cada cargo diferenciado una sola vez, incluso sin cuenta
- **AND** la búsqueda por nombre o cargo respeta el filtro de empresa

#### Scenario: Cambio y baja
- **WHEN** se consulta tras corregir un nombre, iniciar o finalizar una asignación o dar de baja una persona
- **THEN** se muestran los nombres actuales y solo cargos vigentes de personas activas
- **AND** la ficha histórica se conserva en Organización aunque la persona ya no aparezca en Activos

### Requirement: Proyección autorizada en el listado unificado
El servidor SHALL exigir acceso al inventario y a los cargos de la nómina para mostrar personas, y registrar la consulta.

#### Scenario: Permiso limitado
- **WHEN** un usuario con permiso de inventario y sin acceso a las asignaciones abre la lista
- **THEN** el servidor devuelve solo los activos registrados autorizados y omite los datos personales

#### Scenario: Consulta autorizada
- **WHEN** el oficial consulta los activos
- **THEN** para las personas recibe solo identificador personal, nombre, referencia de empresa de ejercicio y cargos
- **AND** la bitácora identifica la consulta sin guardar nombres ni datos de contacto

### Requirement: Compatibilidad de la navegación del inventario
El sistema SHALL mantener operativos los accesos a las personas desde Organización y desde enlaces históricos.

#### Scenario: Acceso desde Organización o un enlace anterior
- **WHEN** se abre el inventario desde Organización o desde la URL anterior de activos de personas
- **THEN** se muestra la lista común y se aplican los permisos del inventario
