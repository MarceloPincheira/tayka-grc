# Spec Delta

## Purpose

Permitir que cada escenario del SGSI documente su evaluación de forma reproducible y conserve la matriz de su método.

## ADDED Requirements

### Requirement: Elegir la unidad y el método
El sistema SHALL admitir un único método por escenario desde el alta, con cargo propietario, empresa operativa y un solo elemento del inventario autorizado.

#### Scenario: Compatibilidad y alcance
- **WHEN** se crea un escenario simple o guiado por activo
- **THEN** se exige un activo visible de la empresa. Se conserva la escala simple de 2 a 100 por omisión y se mantienen los valores históricos.
- **AND** el método de procesos exige exclusivamente un proceso visible de esa empresa. Se rechazan mezclas, referencias ajenas y titulares personales. La consulta respeta los permisos también al buscar por elemento.

### Requirement: Riesgos de activos
El sistema SHALL estimar el valor del activo con la media de confidencialidad, integridad y disponibilidad de 1 a 5 y multiplicarla por la frecuencia de amenaza y la probabilidad de explotación de 1 a 4.

#### Scenario: Cálculo sin redondeo intermedio
- **WHEN** se evalúa un activo con dimensiones 5, 4 y 2, amenaza 4 y vulnerabilidad 2
- **THEN** el puntaje es 29,33 de 80. La matriz 4 × 4 muestra los resultados de cada combinación con ese valor de activo y la banda correspondiente.
- **AND** el residual y la simulación conservan las dimensiones del inherente de referencia y permiten reevaluar amenaza y vulnerabilidad.

### Requirement: Riesgos de procesos
El sistema SHALL determinar la probabilidad sumando uno al número de respuestas afirmativas sobre exposición, frecuencia, participación e incidentes. El impacto va de 1 a 5 y el riesgo inherente es su producto por la probabilidad.

#### Scenario: Estimar protección del conjunto de controles
- **WHEN** con tres respuestas afirmativas e impacto 5 se valora un conjunto de controles con grado 4
- **THEN** el inherente es 20 de 25, el residual específico es 8 y el genérico es 17. Sin protección el factor es 1.
- **AND** se muestra cómo intervienen aplicación, seguimiento, responsabilidad, prevención y evidencia. La matriz 5 × 5 mantiene las coordenadas base y distingue la reducción y su factor.

### Requirement: Trazabilidad y visualización
El sistema SHALL validar y calcular en el servidor los métodos guiados, separar las proyecciones privadas, conservar los datos de cada corte y mostrar la matriz sin abrir el formulario.

#### Scenario: Verificar o proyectar
- **WHEN** se registra una evaluación guiada posterior al inherente
- **THEN** se usa el último inherente a la fecha declarada y se rechazan referencias ausentes, futuras, de otro escenario o sustituidas. Una reducción oficial requiere controles con respaldo válido en la fecha. El borrador admite hipótesis sin alterar la evaluación vigente ni ser visible a otras personas.
- **AND** se rechazan campos manipulados, incompletos, fuera de rango o incompatibles. El historial permite reconstruir el cálculo y revisar las medidas. El vencimiento del respaldo conserva el puntaje.

#### Scenario: Interpretar sin autorizar
- **WHEN** se consulta el listado, la ficha de lectura o la simulación
- **THEN** se ve el método, la matriz y la comparación con sus denominadores correctos. Las bandas orientan el análisis sin aceptar riesgos ni crear tratamientos automáticamente. El resumen compara porcentajes del máximo de cada método y el comité conserva el valor del corte.

### Requirement: Vista general del SGSI
El sistema SHALL mostrar en el panel ejecutivo la distribución de riesgos residuales por celda y el gráfico de brechas de madurez junto con los pendientes de gestión. Ambos gráficos aplican los permisos, la empresa, el alcance y la fecha de corte del panel.

#### Scenario: Explorar los contadores
- **WHEN** se consulta el panel con escenarios autorizados
- **THEN** se cuenta una vez el último residual por riesgo al corte y se separan método y escala. Los activos se ubican por amenaza y vulnerabilidad, los procesos por probabilidad e impacto de base. Sus colores dependen del resultado final cuando hay factores. Los borradores se excluyen y los riesgos sin residual se cuentan aparte.
- **AND** se puede seleccionar una celda ocupada para ver los escenarios, su puntaje y la ficha correspondiente sin abandonar los filtros del panel.

#### Scenario: Conocer brechas y próximos pasos
- **WHEN** se revisa el resumen del SGSI
- **THEN** el gráfico y su alternativa textual comparan la última evaluación de controles aplicables del alcance al corte, con actual, objetivo y proyección cuando exista. Se distingue cero de ausencia. Se identifica cuántos faltan por evaluar y se puede consultar el análisis.
- **AND** se priorizan los pendientes de verificación, seguimiento de acciones y compromisos sin perder el acceso a las cinco vistas de detalle. Si faltan datos se explica qué falta. Una cuenta sin acceso al panel ejecutivo no recibe sus series.
