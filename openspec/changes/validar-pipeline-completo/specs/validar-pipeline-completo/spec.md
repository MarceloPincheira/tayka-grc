# Spec Delta

## Purpose

Garantizar que cada entrega verificada incluya los controles de historial, las pruebas completas y las comprobaciones operativas en instalaciones temporales.

## ADDED Requirements

### Requirement: Escaneo estricto y reproducible
El pipeline SHALL escanear todo el historial y admitir exclusivamente huellas exactas de hallazgos verificados sin secretos reales.

#### Scenario: Reconoce un dato de prueba y una suma de verificación
- **WHEN** se escanea el historial completo con Gitleaks
- **THEN** las dos líneas verificadas dejan de interrumpir la ejecución y un hallazgo nuevo de la misma regla sigue provocando un fallo

### Requirement: Pruebas completas de entrega
La integración SHALL ejecutar análisis estático, formato, integridad de fuente, Pest, tipos, Vitest, conector, compilación, Playwright, accesibilidad, modos del SGSI, ejemplos de UX, carga, recuperación, auditorías de dependencias y escaneo de imágenes.

#### Scenario: Ejecución de cada rama
- **WHEN** se publica una revisión de dev o main
- **THEN** todas las comprobaciones se ejecutan para el commit publicado y los fallos se propagan sin omitir pruebas para obtener un resultado favorable

#### Scenario: Configuración global de prueba
- **WHEN** se ejecutan los escenarios que modifican el SGSI o dependen de ejemplos precargados
- **THEN** cada conjunto trabaja en una instalación temporal separada de la base habitual con un trabajador y se retiran sus recursos al terminar

### Requirement: Etiquetas visibles y accesibles en las matrices
El panel SHALL incluir el texto visible de cada celda en su nombre accesible, con las coordenadas, cantidad y nivel de riesgo.

#### Scenario: Revisión con datos de ejemplo
- **WHEN** una persona consulta una matriz de riesgos del panel en escritorio o móvil
- **THEN** la inicial del nivel y la cifra visible se pueden identificar por voz, incluso cuando la celda está vacía, y la auditoría de accesibilidad comprueba la coincidencia

### Requirement: Dependencias respaldadas por auditorías
Las revisiones publicadas SHALL satisfacer las auditorías configuradas sin desactivar avisos, conservando las restricciones del proyecto.

#### Scenario: Revisión de los archivos de bloqueo
- **WHEN** la auditoría de Composer detecta dependencias afectadas por avisos
- **THEN** se actualizan las versiones bloqueadas necesarias, se verifica una instalación reproducible y se repiten las pruebas y auditorías sin excepciones nuevas de dependencias

### Requirement: Aislamiento de funciones con configuración adicional
En las ramas que incorporen el grupo opcional y la búsqueda documental, las pruebas SHALL separar las escrituras de la configuración global del inventario ordinario y ejecutar el OCR y la inferencia en un entorno de pruebas privado.

#### Scenario: Cambio entre empresas y grupo
- **WHEN** se configura un grupo en el navegador
- **THEN** el enlace a la declaración de alcance aparece únicamente con grupo, se conserva la validación de su destino y las pruebas paralelas de inventario mantienen los filtros por empresa

#### Scenario: Pruebas de documentos e inferencia
- **WHEN** se ejecuta la verificación de una revisión que incluye el procesamiento de documentos
- **THEN** se ejecutan las pruebas del modelo, las búsquedas con inferencia y la lectura del PDF sintético en una base separada, sin usar documentos reales

#### Scenario: Selección por empresa desde una vista consolidada
- **WHEN** los ejemplos incluyen un grupo y se consulta el panel, la búsqueda o la aplicabilidad
- **THEN** la vista consolidada omite el selector de empresa, un enlace de empresa permite cambiar el filtro y limpiar la búsqueda restaura el consolidado

### Requirement: Verificación web en paralelo
El servidor de pruebas SHALL atender las solicitudes simultáneas de los tres trabajadores de Playwright sin que una solicitud bloquee al resto.

#### Scenario: Guardado simultáneo de perfil y ficha
- **WHEN** se guardan una ficha y el nombre de un perfil durante las verificaciones de permisos
- **THEN** se verifican el encabezado, la URL de la ficha y el aviso de éxito del perfil en escritorio y móvil sin omitir aserciones ni reintentar pruebas fallidas

#### Scenario: Inicios de sesión y bitácora en paralelo
- **WHEN** tres trabajadores verifican perfiles y escrituras a la vez
- **THEN** cada parte de Playwright usa un servidor, PostgreSQL y credenciales independientes, las tres partes cubren la suite completa sin reintentos y el fallo de cualquier parte se propaga al pipeline

#### Scenario: Apertura de obligaciones en una base nueva
- **WHEN** el navegador recibe una obligación sintética y su referencia visible en la matriz legal
- **THEN** abre el detalle autorizado y descarta el identificador ausente aunque ninguna prueba anterior haya creado controles

### Requirement: Coincidencias semánticas duplicadas
Cuando la rama contiene el servicio de inferencia, este SHALL calcular una única puntuación por candidato distinto dentro de cada petición.

#### Scenario: Un texto ocupa dos posiciones en el mismo lote
- **WHEN** una consulta incluye dos apariciones del mismo texto, incluso con otros textos entre ellas
- **THEN** ambas posiciones obtienen exactamente el mismo número en cualquier arquitectura, se respeta el orden original y la caché solo conserva vectores de los candidatos

### Requirement: Contraste del formulario de vigencia documental
La prueba de vigencia documental SHALL comprobar el contraste del diálogo una vez aplicado el tema oscuro y terminadas las transiciones de color.

#### Scenario: El tema cambia con el formulario abierto
- **WHEN** se configura la distribución de lectura y se pasa de tema claro a oscuro
- **THEN** la auditoría comprueba el diálogo en escritorio y móvil con el tema oscuro aplicado, sin omitir reglas de contraste ni introducir pausas de duración fija
