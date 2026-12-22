# Spec Delta

## Purpose

Conservar los originales de cada versión, revisar su contenido en equipo y dirigir los cambios a quienes deban aplicarlos.

## ADDED Requirements

### Requirement: 4.1 Representaciones de una misma versión
Tayka GRC SHALL asociar Word editable, PDF firmado y Markdown a una misma versión, distinguiendo originales, transcripciones y copias emitidas por su procedencia, autor, fecha y huella.

#### Scenario: Reunir los tres formatos
- **WHEN** un gestor vincula los tres formatos a una versión y vuelve a abrirla
- **THEN** encuentra cada archivo identificado y puede descargar sus bytes exactos sin duplicar la versión ni cambiar sus vínculos.

#### Scenario: Asociación indebida
- **WHEN** se intenta asociar un archivo de una versión sin permiso o sobrescribir un original confirmado
- **THEN** se rechaza la operación y se conservan los archivos y referencias anteriores.

### Requirement: 4.2 Comparación entre versiones
Tayka GRC SHALL mostrar las adiciones, eliminaciones y modificaciones por sección entre dos versiones autorizadas del mismo documento, identificando la fuente de cada lado.

#### Scenario: Cambio de una cláusula
- **WHEN** el revisor compara dos versiones que difieren en un plazo y un párrafo eliminado
- **THEN** ve el plazo anterior y el nuevo, el párrafo suprimido y la ubicación de ambos cambios.

#### Scenario: Acceso parcial al historial
- **WHEN** se solicita una comparación sin acceso vigente a una de las versiones
- **THEN** se deniega la comparación sin revelar fragmentos ni cantidades de cambios.

### Requirement: 4.3 Transcripción de contenido estructurado
Tayka GRC SHALL conservar tablas, imágenes y numeración en la transcripción revisable de Word y PDF e identificar las partes que requieren cotejo manual.

#### Scenario: Estructura recuperable
- **WHEN** se transcribe una sección numerada con una tabla y una imagen incrustada
- **THEN** el revisor encuentra la numeración, las filas y columnas y la imagen en su posición relativa, junto a la referencia al original.

#### Scenario: Contenido ilegible
- **WHEN** una tabla o imagen no se puede recuperar de forma segura
- **THEN** la transcripción queda parcial, señala la ubicación pendiente y permite cotejarla con el original íntegro.

### Requirement: 4.4 Comentarios por fragmento
Tayka GRC SHALL vincular cada hilo de revisión con la versión y el fragmento comentado y conservar autoría, respuestas y resolución.

#### Scenario: Resolver una observación
- **WHEN** un revisor comenta un párrafo y otro responde y resuelve la observación
- **THEN** ambos pueden consultar el párrafo, las intervenciones y quién resolvió el hilo y cuándo.

#### Scenario: Fragmento eliminado
- **WHEN** una nueva versión elimina el párrafo comentado
- **THEN** el hilo permanece en la versión de origen sin desplazarse a otro párrafo ni aparecer en la copia pública.

### Requirement: 4.5 Control de cambios
Tayka GRC SHALL permitir aceptar o rechazar por separado cada cambio propuesto sobre un borrador y registrar el texto anterior, la propuesta, sus autores y la decisión fechada.

#### Scenario: Decisión parcial
- **WHEN** un revisor autorizado acepta una inserción y rechaza una eliminación
- **THEN** el borrador incorpora la inserción, conserva el texto que se proponía eliminar y mantiene las dos decisiones en el historial.

#### Scenario: Texto de partida desactualizado
- **WHEN** otra edición modifica el fragmento antes de aceptar la propuesta
- **THEN** se señala el conflicto y se exige revisar de nuevo el fragmento sin sobrescribir la edición.

### Requirement: 4.6 Autoguardado y recuperación de borradores
Tayka GRC SHALL guardar automáticamente el trabajo en curso, mostrar el estado del guardado y permitir reanudarlo sin publicar ni sustituir la versión confirmada.

#### Scenario: Recuperar la última edición
- **WHEN** el autor reabre el editor tras una interrupción posterior al autoguardado
- **THEN** recupera el contenido guardado y su fecha, mientras los lectores siguen viendo la versión vigente.

#### Scenario: Escrituras concurrentes
- **WHEN** se intenta autoguardar sobre un borrador modificado desde otra sesión
- **THEN** se conserva la revisión más reciente del servidor y se ofrece recuperar los cambios locales para conciliarlos.

### Requirement: 4.7 Aprobaciones múltiples por versión
Tayka GRC SHALL exigir las aprobaciones configuradas por tipo documental sobre el mismo contenido, respetar la segregación aplicable y registrar cada decisión, responsable y fecha.

#### Scenario: Completar dos aprobaciones
- **WHEN** dos personas habilitadas aprueban la misma versión que exige ambas decisiones
- **THEN** la primera aprobación deja la versión en revisión y la segunda completa la aprobación sin adelantar la publicación.

#### Scenario: Intento de reutilizar una decisión
- **WHEN** se repite un voto o se pretende contar la aprobación de una versión sustituida
- **THEN** la decisión no cubre otra aprobación requerida ni permite publicar la versión pendiente.

### Requirement: 4.8 Revisión periódica y alertas
Tayka GRC SHALL programar la revisión documental por responsable, periodicidad y fecha, avisar de la proximidad y el atraso y conservar el resultado de cada revisión.

#### Scenario: Ratificar el contenido
- **WHEN** el responsable recibe el aviso y confirma que el documento sigue siendo adecuado
- **THEN** se registran la conclusión, el autor y la fecha y se calcula la próxima revisión sin cambiar la vigencia.

#### Scenario: Revisión vencida
- **WHEN** se procesa dos veces el mismo vencimiento sin respuesta
- **THEN** queda una revisión atrasada y un solo aviso de atraso por destinatario, sin renovación automática.

### Requirement: 4.9 Distribución a personas afectadas
Tayka GRC SHALL dirigir la distribución del cambio y las solicitudes de lectura solo a las personas afectadas y autorizadas según empresa, área y cargo, conservando el aviso general de aprobación de políticas.

#### Scenario: Cambio limitado a un área
- **WHEN** el oficial confirma los destinatarios de un cambio que afecta a una sola área
- **THEN** solo sus integrantes autorizados reciben la solicitud y su plazo empieza cuando la versión está publicada, vigente y disponible para cada uno.

#### Scenario: Lector ajeno al cambio
- **WHEN** una persona con acceso a la política queda fuera del alcance afectado
- **THEN** conserva el aviso de aprobación sin recibir la distribución dirigida ni acumular una lectura pendiente.

### Requirement: 4.10 Custodia de originales firmados
Tayka GRC SHALL preservar el original firmado, su huella, versión y datos declarados de firma para una futura integración, sin invocar servicios de firma ni atribuir una validación externa.

#### Scenario: Recuperar el ejemplar firmado
- **WHEN** una persona autorizada descarga el PDF incorporado como firmado después de emitir otra copia
- **THEN** recibe el original íntegro y puede distinguir su firmante y fecha declarados de los datos de emisión de la copia.

#### Scenario: Original alterado
- **WHEN** la huella del original ya no coincide con la registrada
- **THEN** se bloquea la descarga y se registra la incidencia sin sustituir el archivo por una copia regenerada.

### Requirement: 4.11 Revisión de coherencia mediante MCP
Tayka GRC SHALL permitir un cotejo opcional mediante MCP de contenido autorizado con otras versiones, políticas y controles, presentando posibles contradicciones con sus fuentes para decisión humana.

#### Scenario: Plazos discordantes
- **WHEN** el titular autoriza los fragmentos concretos de dos fuentes que indican plazos distintos
- **THEN** el revisor puede cotejar las referencias, confirmar o descartar la observación y conservar su decisión sin modificar los originales.

#### Scenario: Envío cancelado
- **WHEN** el titular cancela la salida de texto o pierde acceso a una fuente antes del envío
- **THEN** se impide la transferencia y sigue disponible la revisión manual del contenido autorizado.

### Requirement: 4.12 Impacto de una modificación documental
Tayka GRC SHALL identificar los controles, riesgos y obligaciones vinculados a la versión modificada y permitir registrar qué referencias requieren revisión y quién debe atenderlas.

#### Scenario: Sustitución de un procedimiento
- **WHEN** se publica una versión que cambia el plazo de una obligación respaldada por un control
- **THEN** el responsable puede seguir el vínculo hasta el control, la obligación y los riesgos afectados y registrar la revisión de cada uno.

#### Scenario: Evaluación previa
- **WHEN** una evaluación histórica utilizó la versión sustituida
- **THEN** conserva su referencia, resultado y fecha, sin atribuirle automáticamente el respaldo de la nueva versión.
