## ADDED Requirements

### Requirement: Ciclo de evaluación con alcance definido
El sistema SHALL organizar ciclos por empresa, período, método y conjunto explícito de escenarios existentes, con criterio de apetito, umbral porcentual de referencia y próxima revisión.

#### Scenario: Seleccionar escenarios y reanudar
- **WHEN** el responsable crea un ciclo con escenarios autorizados de la misma empresa y método
- **THEN** se conserva la selección sin duplicar riesgos ni evaluaciones y se puede volver desde cada ficha al avance del ciclo.
- **AND** una revisión futura permite preparar otro ciclo sin copiar puntajes ni tratamientos.

#### Scenario: Proteger el perímetro
- **WHEN** una selección incluye escenarios repetidos, ajenos, de otro método o fuera de permiso
- **THEN** se rechaza el lote completo.
- **AND** al consultar, evaluar, cerrar o imprimir se comprueban nuevamente los permisos del actor sobre la empresa y los riesgos del ciclo.

### Requirement: Revisión de tratamientos y cierre histórico
El sistema SHALL exigir para cada escenario una evaluación inherente y residual del período, una estrategia de tratamiento y su justificación, y registrar el cierre con actor, fecha y resultados históricos.

#### Scenario: Registrar la revisión
- **WHEN** la persona con permiso de gestión elige reducir, evitar, transferir o aceptar y justifica la estrategia
- **THEN** se vincula a las evaluaciones reales del período, se informa si el residual supera el umbral y se registra la autoría.
- **AND** la estrategia no crea aceptaciones formales, nuevas acciones ni modifica el residual. Las simulaciones privadas no cuentan.

#### Scenario: Evitar un cierre desactualizado
- **WHEN** falta una evaluación, cambió su referencia, falta una revisión o la verificación del respaldo está pendiente
- **THEN** se identifica el pendiente y se impide cerrar el ciclo hasta actualizarlo.

#### Scenario: Revaluar el mismo día
- **WHEN** en una matriz simple se registra otra evaluación inherente en la misma fecha que un residual anterior
- **THEN** se usa el orden de registro para desempatar y se exige actualizar el residual antes de revisar el tratamiento.

#### Scenario: Conservar el corte
- **WHEN** se cierra un ciclo completo y se modifica posteriormente el riesgo en su ficha
- **THEN** la consulta y la impresión para PDF conservan el título, los puntajes, las fechas, los criterios y las estrategias del cierre sin aceptar más ediciones.

### Requirement: Matrices comparables del alcance
El sistema SHALL permitir consultar el inherente y el residual en el panel y los ciclos, agrupando por método y escala, sin mezclar simulaciones ni inferir coordenadas.

#### Scenario: Contar y explorar
- **WHEN** hay un escenario sin evaluar, otro con solo inherente y otro con ambas evaluaciones
- **THEN** se cuentan dos inherentes y un residual y se distinguen la ausencia de evaluación, la falta de residual y la verificación pendiente.
- **AND** al seleccionar una celda se muestran únicamente sus escenarios autorizados, con el mismo puntaje y denominador que la tabla, conservando los filtros del panel y la fecha de corte.

#### Scenario: Detectar antecedentes incompletos
- **WHEN** existe una evaluación residual sin inherente
- **THEN** se muestra el residual y se señala la falta de inherente sin inventar una posición en su matriz.

### Requirement: Título de escenario corregible
El sistema SHALL permitir corregir el título de un riesgo con permiso de gestión y registrar el cambio en bitácora sin sustituir la identidad ni las relaciones del escenario.

#### Scenario: Proteger cambios concurrentes
- **WHEN** se presenta una corrección con el título anterior
- **THEN** solo se guarda si aún coincide y se conservan autor, título anterior y título nuevo, sin cambiar evaluaciones, propietario ni acciones.
