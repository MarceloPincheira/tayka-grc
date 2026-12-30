# Spec Delta

## Purpose

Explicar cómo se propagan los efectos de un cambio y seguir cada corrección desde la prueba que la origina hasta la comprobación de su eficacia.

## ADDED Requirements

### Requirement: 5.1 Mapa interactivo de relaciones
Tayka GRC SHALL permitir explorar en ambos sentidos las relaciones autorizadas entre procesos, servicios, terceros, activos, controles, evidencias, riesgos y acciones, mostrando el motivo de cada vínculo.

#### Scenario: Explorar una dependencia
- **WHEN** una persona expande un proveedor, selecciona un servicio y filtra por sociedad
- **THEN** puede seguir el recorrido hasta los procesos y activos afectados y abrir sus fichas sin duplicar nodos al recorrer un ciclo.

#### Scenario: Rama restringida
- **WHEN** una relación conduce a un recurso fuera del alcance autorizado
- **THEN** el mapa omite el vínculo y el recurso, incluidos sus identificadores y su contribución a los recuentos visibles.

### Requirement: 5.2 Análisis de impacto
Tayka GRC SHALL explicar las consecuencias directas e indirectas de un cambio de dependencia, una falla de control o la pérdida de respaldo, indicando las rutas, sociedades y responsables afectados.

#### Scenario: Vence el último respaldo suficiente
- **WHEN** una sociedad pierde el último respaldo vigente de un control compartido
- **THEN** se muestra la verificación pendiente en esa sociedad y en el grupo, junto con los riesgos, decisiones y acciones relacionados.
- **AND** El estado de implementación sigue intacto. La última evaluación residual conserva su valor y fecha.

#### Scenario: Respaldo alternativo
- **WHEN** sigue vigente otra evidencia suficiente para el mismo control, sociedad y período
- **THEN** se identifica el vencimiento sin declarar pendiente la verificación por esa causa ni afectar otras sociedades.

### Requirement: 5.3 Acción correctiva desde una prueba no conforme
Tayka GRC SHALL permitir crear una acción correctiva o vincular una existente desde una prueba no conforme, conservando la aplicación, el período, los pasos incumplidos y el respaldo de origen.

#### Scenario: Corrección compartida
- **WHEN** el responsable crea una acción desde una prueba no conforme y la vincula después a dos riesgos
- **THEN** ambos riesgos muestran la misma acción, su responsable, plazo y prueba de origen, con evaluación separada del efecto en cada riesgo.

#### Scenario: Origen incompatible
- **WHEN** se intenta usar como origen una prueba conforme o de una sociedad no autorizada
- **THEN** se rechaza la operación sin crear acciones ni modificar los vínculos existentes.

### Requirement: 5.4 Análisis de causa raíz
Tayka GRC SHALL permitir documentar la causa raíz de una no conformidad mediante los cinco porqués o un diagrama de Ishikawa y vincular las conclusiones con evidencias y acciones correctivas.

#### Scenario: Reconstruir el análisis
- **WHEN** el responsable guarda una cadena de preguntas y respuestas o un diagrama de causas agrupadas por categoría
- **THEN** puede reabrir el análisis con su estructura, hipótesis, causa confirmada, justificación y medidas asociadas.

#### Scenario: Hipótesis sin confirmar
- **WHEN** el análisis contiene únicamente posibles causas
- **THEN** se conserva como pendiente sin presentar una hipótesis como conclusión ni dar por resuelta la no conformidad.

### Requirement: 5.5 Verificación independiente y reapertura
Tayka GRC SHALL separar la ejecución de la acción correctiva de la evaluación de su eficacia y conservar cada verificación con criterio, evidencia, resultado, fecha y autor independiente.

#### Scenario: Corrección eficaz
- **WHEN** una persona autorizada distinta del ejecutor comprueba con evidencia que se cumple el criterio acordado
- **THEN** registra el resultado favorable y puede cerrar la corrección con el historial de su ejecución.

#### Scenario: Reincidencia comprobada
- **WHEN** una nueva verificación independiente demuestra que la corrección fue ineficaz
- **THEN** se reabre la acción con el motivo y el respaldo de la nueva prueba y se conserva el cierre anterior.

#### Scenario: Autoverificación
- **WHEN** quien ejecutó la corrección intenta certificar su eficacia, incluso como suplente
- **THEN** se deniega la decisión y la acción sigue pendiente de verificación independiente.
