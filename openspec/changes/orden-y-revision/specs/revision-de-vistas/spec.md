## Purpose

Detectar pérdidas de contexto, errores de cálculo y fallos de carga en las vistas del sistema.

## ADDED Requirements

### Requirement: Coherencia numérica
La interfaz SHALL respetar la precisión de los puntajes registrados y la unidad de análisis.

#### Scenario: Promedio y avance
- **WHEN** se promedian dos puntajes de 64 y 69,33 o se presenta avance de 199 sobre 200
- **THEN** se muestran 66,67 y 99,5 % respectivamente y solo se indica 100 % al alcanzar la totalidad

#### Scenario: Brechas por alcance
- **WHEN** un control tiene varios alcances evaluados
- **THEN** los recuentos de brechas indican la unidad correspondiente a las evaluaciones

#### Scenario: Priorización del radar
- **WHEN** dos controles tienen brechas medias de 3/8 y 5/13, ambas mostradas como 0,38
- **THEN** el radar prioriza el segundo por su mayor brecha antes del redondeo

### Requirement: Carga y navegación
Las páginas de la navegación principal SHALL cargar sin errores de página, recursos ni consola en el recorrido de comprobación.

#### Scenario: Recorrido completo en un entorno aislado
- **WHEN** se ejecuta el conjunto de pruebas de navegador en escritorio y móvil
- **THEN** los accesos de un solo uso de prueba alcanzan para ambos recorridos sin reutilizar códigos ni modificar las cuentas reales

#### Scenario: Ciclos y búsqueda
- **WHEN** se entra en un ciclo de evaluación o se aplican filtros a una búsqueda
- **THEN** Riesgos permanece activo al visitar los ciclos y la búsqueda conserva la posición al filtrar

#### Scenario: Cortes e indicadores de revisión por la dirección
- **WHEN** se consulta un informe a una fecha anterior al alta de un riesgo, acción, vínculo o hallazgo con historial de creación
- **THEN** los totales del corte excluyen las altas posteriores y un indicador sin valor aparece sin medición

#### Scenario: Destinos y permisos
- **WHEN** se abre un elemento afectado desde la revisión documental
- **THEN** se llega al riesgo u obligación autorizado correspondiente
- **AND** el resumen solo ofrece enlaces a módulos disponibles y descarta selecciones de alcance incompatibles al cambiar el corte

#### Scenario: Alcance del resumen al cambiar la fecha de corte
- **WHEN** la fecha elegida queda fuera de la vigencia del alcance o precede a su primera decisión visible
- **THEN** el filtro advierte del cambio y consulta todos los alcances permitidos para el nuevo corte
- **AND** una fecha dentro del intervalo conserva el alcance seleccionado

#### Scenario: Avance de acciones y consistencia entre canales
- **WHEN** una importación intenta completar una corrección que exige verificación independiente
- **THEN** se impide el cierre por Excel con el mismo criterio que en el formulario y se conserva el registro sin cambios
- **AND** el diagnóstico de revisión indica que el avance es el de la consulta y que el avance histórico requiere el corte guardado en esa fecha

#### Scenario: Reversión de una carga con corrección pendiente
- **WHEN** una reversión de Excel devolvería al 100 % una acción que ahora requiere verificar una corrección
- **THEN** se protege la acción, se mantiene su avance y se informa de la protección al revertir
- **AND** se permiten cambios parciales, la selección de otros campos y la reimportación de una corrección ya verificada cuando el avance permanece al 100 %

#### Scenario: Accesibilidad de matrices y radar
- **WHEN** se consulta la matriz con ayudas de lectura o se reduce el panel a 320 píxeles
- **THEN** el nombre accesible de cada botón contiene su texto visible y el radar no desborda la página al cambiar el tamaño

#### Scenario: Reglas por empresa y alcance
- **WHEN** se alterna entre toda la empresa y un alcance de revisión de evidencias
- **THEN** los campos y el botón para guardar corresponden a la selección, incluso con el primer identificador de alcance
- **AND** volver a la empresa permite guardar sus reglas y ver la confirmación
