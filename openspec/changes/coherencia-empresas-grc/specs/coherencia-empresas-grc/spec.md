# Spec Delta

## Purpose

Aplicar de forma coherente el grupo empresarial opcional y los límites de empresa en toda la navegación de Tayka GRC.

## ADDED Requirements

### Requirement: Identidad independiente de la custodia
La navegación SHALL distinguir el nombre del grupo de la custodia documental sin divulgar la identidad de la empresa custodia.

#### Scenario: Grupo con cualquiera de las modalidades documentales
- **WHEN** se configura un grupo con custodia central o con empresa por documento
- **THEN** las consultas consolidadas de Resumen, indicadores, Controles, Evidencias, búsqueda, inventario, terceros, riesgos, incidentes, acciones y auditorías reconocen el mismo grupo
- **AND** sólo la custodia central permite sustituir la elección de empresa en un alta documental

#### Scenario: Sin grupo
- **WHEN** se trabaja sin nombre de grupo
- **THEN** las consultas muestran empresas y admiten filtros por empresa cuando corresponda, sin tratar el directorio como grupo

#### Scenario: Acceso acotado
- **WHEN** el usuario tiene un acceso limitado por empresa o por auditoría
- **THEN** sólo se incluyen las empresas permitidas y el lector restringido no recibe la identidad corporativa de navegación

### Requirement: Destinos operativos
El GRC SHALL usar únicamente empresas reales autorizadas en opciones de empresa y preservar los enlaces filtrados.

#### Scenario: Selección individual y colectiva
- **WHEN** se consulta un módulo o se registra una operación con o sin grupo
- **THEN** la identidad corporativa no es una opción de empresa ni se cuenta como empresa y el modo colectivo respeta las excepciones de empresas
- **AND** se conservan los filtros explícitos y las empresas obligatorias de cada registro

#### Scenario: Enlace a una búsqueda filtrada sin coincidencias visibles
- **WHEN** el enlace lleva un filtro de empresa y ninguna coincidencia autorizada aporta el nombre de esa empresa
- **THEN** se muestra un estado neutro para el filtro activo sin revelar el nombre, confirmar su existencia ni mostrar «Todas» como valor seleccionado
- **AND** se puede limpiar el filtro y volver al conjunto autorizado

#### Scenario: Empresas usuarias de un servicio de proveedor
- **WHEN** se registra un servicio para una o varias empresas
- **THEN** con grupo se proponen todas las empresas gestionables y se admite desmarcar excepciones, mientras que sin grupo se propone únicamente la empresa si es la única gestionable
- **AND** la contratante es opcional e independiente y editar el uso de una empresa conserva el resto
- **AND** la casilla y el nombre comparten una fila seleccionable de al menos 44 píxeles de alto también fuera de Controles

### Requirement: Vocabulario sin grupo
El GRC SHALL identificar la organización sin presuponer filiales ni inventar nombres de grupo.

#### Scenario: Organización, permisos e indicadores sin grupo
- **WHEN** se consultan el resumen, los indicadores, la imagen institucional y el catálogo de accesos sin un grupo configurado
- **THEN** se habla de empresas, de la organización o de todo el directorio, salvo para opciones explícitas de configuración o referencias históricas

#### Scenario: Plantillas, vistas previas y exportaciones
- **WHEN** un documento no tiene sello de grupo ni hay un grupo configurado
- **THEN** el nombre y el logo se presentan con referencia neutra o de empresa sin marcadores ficticios
- **AND** se respeta el sello histórico si existe y se conserva la resolución del grupo actual para versiones sin sello cuando se configure uno
