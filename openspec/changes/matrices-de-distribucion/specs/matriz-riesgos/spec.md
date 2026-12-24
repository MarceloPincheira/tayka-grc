## ADDED Requirements

### Requirement: Distribución conjunta de riesgos en una escala fija

Riesgos SHALL mostrar simultáneamente las distribuciones inherente y residual actual de los escenarios visibles para la metodología y escala elegidas. Las matrices SHALL conservar todos los niveles de ambos ejes al cambiar los filtros de búsqueda o empresa. Cada celda SHALL mostrar el producto base de los ejes en pequeño, el recuento numérico como valor principal y el promedio de los puntajes registrados debajo del recuento.

#### Scenario: Varios escenarios con distinto puntaje en la misma celda
- **WHEN** dos riesgos del método Por proceso de escala 5 × 5 comparten las coordenadas residuales con factores de protección distintos
- **THEN** la celda residual muestra el recuento 2 y el promedio aritmético de ambos puntajes, y permite consultar cada escenario, y la fase inherente conserva sus propios resultados en una cuadrícula 5 × 5

#### Scenario: Riesgos de otras escalas
- **WHEN** el registro contiene métodos o escalas diferentes
- **THEN** cada matriz cuenta únicamente los puntos del método y escala seleccionados, conserva las celdas vacías y permite abrir los escenarios de la celda elegida

#### Scenario: Búsqueda sin resultados para una fase
- **WHEN** un filtro deja una fase sin evaluaciones
- **THEN** la cuadrícula conserva su escala y muestra el recuento 0 y un guion para el promedio en todas las celdas

#### Scenario: Celdas proporcionadas entre ambas fases
- **WHEN** se muestran celdas vacías y celdas con recuentos y promedios de distinta longitud
- **THEN** todas las celdas de datos tienen la misma anchura, altura y proporción rectangular en ambas matrices para la escala elegida
- **AND** los ejes parten en 1 desde la esquina inferior izquierda, con X abajo e Y a la izquierda
- **AND** la cuadrícula usa desplazamiento interno si necesita más espacio en una pantalla estrecha

#### Scenario: Color de la celda según el producto de los ejes
- **WHEN** la metodología tiene bandas definidas y una coordenada está vacía o contiene puntajes ajustados
- **THEN** el fondo de la celda y su descripción corresponden a la banda del producto de sus ejes, con los umbrales de la metodología elegida
- **AND** el promedio registrado se presenta por separado y la misma coordenada tiene el mismo color en ambas fases, en Riesgos y en el Panel ejecutivo

#### Scenario: La escala por activo de 4 × 4 muestra ambos extremos
- **WHEN** se muestra la cuadrícula por activo
- **THEN** el producto base usa las bandas orientativas Bajo 1–4, Medio 5–8, Alto 9–12 y Crítico 13–16
- **AND** la esquina 1 × 1 es verde y la esquina 4 × 4 es roja en ambas fases y vistas
- **AND** los puntajes del escenario por activo siguen expresándose sobre 80

### Requirement: Estado de evaluación como filtro del listado de escenarios

El selector de estado de evaluación SHALL presentarse en el listado de escenarios y aplicarse únicamente a sus filas. Las matrices SHALL seguir usando el mismo conjunto de riesgos que resulte de la búsqueda, la empresa y la metodología y escala elegidas.

#### Scenario: Consulta de escenarios sin residual
- **WHEN** se selecciona «Sin residual» en el listado
- **THEN** el listado oculta los escenarios evaluados y ambas matrices conservan sus recuentos y puntajes
- **AND** elegir otro estado o volver a «Todos» modifica únicamente el listado
