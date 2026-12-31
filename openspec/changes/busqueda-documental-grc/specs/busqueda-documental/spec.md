## Purpose

Encontrar documentos por sus palabras y conceptos de continuidad desde la cabecera y los resultados completos, con el mismo acceso efectivo que en la biblioteca.

## ADDED Requirements

### Requirement: Búsqueda en archivos

El buscador SHALL localizar documentos por título, código DOC, texto de Markdown, Word DOCX y PDF con capa de texto. También debe considerar la última transcripción válida del archivo.

#### Scenario: Texto recuperable
- **WHEN** una expresión solo aparece en un archivo autorizado
- **THEN** se devuelve una coincidencia por documento con su versión accesible y un pasaje breve
- **AND** la segunda consulta evita reconvertir el mismo archivo y las versiones nuevas sustituyen su texto

#### Scenario: Archivo ilegible
- **WHEN** un archivo no permite extraer texto o falla su conversión
- **THEN** se mantienen las demás coincidencias y se evita devolver contenido no verificado

### Requirement: Relevancia y acceso al resultado

La búsqueda SHALL contemplar mayúsculas, tildes, orden independiente de palabras, prefijos y sinónimos específicos de recuperación y continuidad, respetando los demás términos significativos de la consulta.

#### Scenario: Recuperación ante desastres
- **WHEN** existen una ficha que describe recuperación ante una situación de crisis o desastre, un plan de continuidad y un documento que menciona DRP, todos legibles
- **THEN** «recuperación ante desastres» y el prefijo «recuperación ante desas» incluyen los tres en los primeros cinco resultados del escenario
- **AND** se reconocen DRP, BCP, disaster recovery y continuidad del negocio con prioridad de coincidencia directa sobre términos relacionados

#### Scenario: Desempate por contexto
- **WHEN** una búsqueda de continuidad o recuperación encuentra dos documentos con el mismo nivel de coincidencia
- **THEN** se prioriza el que contiene referencias a ambos conceptos sobre la mención aislada, sin desplazar una coincidencia literal

#### Scenario: Resultados globales
- **WHEN** la persona consulta desde la cabecera o abre los resultados completos
- **THEN** los cinco primeros coinciden en orden, funcionan los filtros por tipo y empresa y la paginación, y cada resultado documental abre la versión permitida en Documentos o Mis lecturas
- **AND** los resultados documentales muestran estado y resaltados accesibles sin interpretar HTML, tanto en móvil como en escritorio, conservando teclado, recientes y búsqueda de otros registros

### Requirement: Confidencialidad

El servidor SHALL limitar títulos, fragmentos, identificadores, filtros, recuentos y referencias a versiones autorizadas en la consulta actual. Los derivados de texto deben quedar protegidos en reposo.

#### Scenario: Permisos y estado
- **WHEN** una persona cuenta con lectura de la publicación vigente y existe un borrador restringido
- **THEN** solo puede encontrar la publicación vigente y un gestor autorizado puede encontrar la última versión legible
- **AND** no se incluyen adjuntos de evidencias, versiones sin confirmar, dañadas, obsoletas ni publicaciones vencidas

#### Scenario: Revocación o usuario ajeno
- **WHEN** se revoca o caduca un permiso, el usuario solo tiene permisos de metadatos, carece de acceso o intenta suplantar a otro actor
- **THEN** los resultados posteriores no revelan el documento ni su contenido, incluso tras búsquedas de otra persona
- **AND** los eventos de búsqueda no contienen términos ni texto de documentos
