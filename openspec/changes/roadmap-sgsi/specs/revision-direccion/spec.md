# Spec Delta

## Purpose

Conservar la información examinada por auditoría, comité y dirección, comparar períodos y dar seguimiento a las decisiones tomadas.

## ADDED Requirements

### Requirement: 6.4 Corte histórico
Tayka GRC SHALL preservar por corte la fecha, el alcance, el responsable, los resultados, las reglas de cálculo y las versiones de respaldo consideradas, con consulta sujeta a permisos vigentes.

#### Scenario: Reconstruir una decisión
- **WHEN** una evaluación cambia después del cierre y se vuelve a consultar el corte
- **THEN** se muestran los valores y referencias originales y se distingue la situación actual sin recalcular el histórico.

#### Scenario: Permiso retirado
- **WHEN** quien consulta pierde el acceso a un respaldo histórico
- **THEN** se oculta el detalle restringido y se identifica la vista parcial sin alterar el corte conservado.

### Requirement: 6.5 Comparación de períodos
Tayka GRC SHALL comparar cortes autorizados, mostrar la evolución de indicadores, riesgos, controles y pendientes y distinguir las variaciones de los cambios de alcance o método.

#### Scenario: Indicador comparable
- **WHEN** la cobertura pasa de tres a cuatro sociedades implementadas sobre las mismas cinco aplicables
- **THEN** se muestran 60 %, 80 % y una mejora de 20 puntos porcentuales con acceso al desglose autorizado de cada corte.

#### Scenario: Escala incompatible
- **WHEN** los puntajes de riesgo corresponden a escalas incompatibles
- **THEN** se muestran las dos escalas y sus resultados por separado y se explica por qué no se calcula la variación.

### Requirement: 6.6 Revisión por la dirección
Tayka GRC SHALL reunir en una revisión del SGSI el corte utilizado, participantes, acuerdos previos, cambios, riesgos, objetivos, resultados de auditoría, desempeño y oportunidades de mejora, junto con las decisiones y recursos acordados.

#### Scenario: Formalizar la revisión
- **WHEN** la dirección confirma las conclusiones y decisiones de una revisión
- **THEN** se conserva el acta con fecha, participantes, entradas examinadas, decisiones y acuerdos vinculados al corte.

#### Scenario: Corrección de un acta formalizada
- **WHEN** se solicita corregir una conclusión ya formalizada
- **THEN** se exige una enmienda identificable y se preserva el texto original con su autoría.

### Requirement: 6.7 Informes Word y PDF con plantillas
Tayka GRC SHALL generar informes de auditoría, comité y dirección en Word editable y PDF desde un corte y una plantilla identificados por versión, verificando los permisos al generar y descargar.

#### Scenario: Dos formatos del mismo informe
- **WHEN** una persona autorizada genera ambos formatos con la misma plantilla y corte
- **THEN** los dos informes conservan secciones, cifras, alcance, fecha y referencias coincidentes y quedan identificados en el historial de emisiones.

#### Scenario: Revocación durante la generación
- **WHEN** se retira el acceso a una fuente antes de ejecutar el trabajo o entregar el archivo generado
- **THEN** se deniega la emisión o descarga que incluya esa fuente y se registra el resultado.

### Requirement: 6.8 Seguimiento de acuerdos
Tayka GRC SHALL vincular los acuerdos del comité y de dirección con su acta, responsable, plazo, estado, acciones y evidencias de cierre y trasladar los pendientes a la revisión siguiente.

#### Scenario: Compromiso vencido
- **WHEN** se prepara la siguiente revisión con un acuerdo vencido que ya tiene una acción en curso
- **THEN** se incluye el acuerdo con su origen, atraso y avance sin duplicar la acción.

#### Scenario: Cierre sin respaldo
- **WHEN** se intenta cerrar un acuerdo sin la evidencia requerida
- **THEN** el acuerdo permanece pendiente y conserva sus compromisos y fechas anteriores.

### Requirement: 6.9 Paneles configurables de indicadores
Tayka GRC SHALL permitir seleccionar y ordenar indicadores clave de desempeño (KPI), definir objetivos y umbrales opcionales por empresa y consultar fuentes, fórmula y resultados por país, sociedad, alcance y período.

#### Scenario: Explicar un indicador
- **WHEN** una persona autorizada configura un KPI con objetivo y umbrales y abre su resultado
- **THEN** ve el valor, la unidad, la fecha, el cumplimiento del objetivo y los registros autorizados que sustentan el cálculo.

#### Scenario: Filtro de presentación
- **WHEN** se selecciona una sola sociedad para explorar un indicador corporativo
- **THEN** el denominador corporativo conserva todas las sociedades aplicables y el desglose respeta los permisos vigentes.

### Requirement: 6.10 Borrador de informe mediante MCP
Tayka GRC SHALL permitir preparar de forma opcional un borrador mediante MCP desde un corte autorizado, con fuentes por conclusión y revisión humana antes de formalizar o distribuir el informe.

#### Scenario: Resumen con respaldo
- **WHEN** el titular confirma los datos que puede compartir del corte seleccionado
- **THEN** obtiene un borrador editable que identifica el corte y permite cotejar cada conclusión con sus fuentes y aceptarla o descartarla.

#### Scenario: Conclusión sin fuente
- **WHEN** una propuesta contiene una afirmación sin respaldo verificable
- **THEN** se marca para revisión sin presentarla como hecho, registrar acuerdos ni emitir el informe automáticamente.
