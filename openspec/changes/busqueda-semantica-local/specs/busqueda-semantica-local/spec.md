## ADDED Requirements

### Requirement: Coincidencia semántica local
El buscador SHALL relacionar consultas en lenguaje natural con títulos de las fuentes globales y pasajes de documentos autorizados mediante un modelo local de vectores semánticos.

#### Scenario: Paráfrasis y precisión
- **WHEN** la consulta y un registro expresan la misma intención con vocabulario distinto
- **THEN** la sugerencia y el resultado completo incluyen la coincidencia señalada «Por significado», con el fragmento pertinente si es un documento
- **AND** una coincidencia directa conserva su prioridad y no se duplican registros ni aparecen candidatos de baja similitud

#### Scenario: Navegación y filtros
- **WHEN** se busca desde móvil o escritorio con texto, teclado o filtros
- **THEN** el orden de las sugerencias coincide con los primeros resultados completos sin filtros, se respetan empresa, tipo, paginación y destino y las siglas y códigos siguen funcionando

### Requirement: Autorización y disponibilidad
El sistema SHALL aplicar los permisos antes de enviar texto al motor interno y antes de mostrar resultados. La búsqueda de texto seguirá disponible de forma independiente.

#### Scenario: Revocación o contenido restringido
- **WHEN** el usuario carece de acceso a un registro o a una versión, incluso tras una búsqueda autorizada previa
- **THEN** la consulta del usuario excluye esos textos del motor y evita revelar nombres, pasajes, referencias, filtros y recuentos

#### Scenario: Fallos o servicio desactivado
- **WHEN** el motor está desactivado, tarda en responder o entrega una respuesta inválida
- **THEN** el buscador mantiene la búsqueda habitual sin registrar texto de consultas ni documentos, sin redirecciones ni dependencia externa

#### Scenario: Inferencia aislada
- **WHEN** se ejecuta el motor sin acceso a Internet
- **THEN** las paráfrasis reciben mayor similitud que los ejemplos irrelevantes y se reutilizan vectores en memoria sin persistir los textos
