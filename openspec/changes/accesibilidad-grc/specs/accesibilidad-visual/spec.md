## Purpose

Facilitar la lectura y la operación de Tayka GRC con baja visión, percepción cromática reducida, teclado o sensibilidad al movimiento.

## ADDED Requirements

### Requirement: Información independiente del color

Las matrices de ejemplo y de producto SHALL identificar las bandas con marcas visibles y leyendas textuales, junto al valor o recuento y el nombre accesible. La navegación y los controles de selección compartidos SHALL identificar su estado por forma, marca o texto.

#### Scenario: Distinguir niveles en una matriz

- **WHEN** una persona consulta las matrices de la guía, el panel o la evaluación sin distinguir colores
- **THEN** puede relacionar cada nivel con la leyenda y leer la cifra sin alterar el cálculo ni los controles
- **AND** una matriz sin bandas no inventa clasificaciones

#### Scenario: Navegación y gráficos

- **WHEN** se omite el color
- **THEN** el destino activo y las opciones pulsadas se distinguen por una señal adicional y las series de gráficos mantienen trazos o marcadores distintos y alternativa tabular

### Requirement: Controles perceptibles y operables

El sistema SHALL ofrecer foco visible, etiquetas accesibles coherentes con el texto visible y contraste mínimo de 4,5 a 1 para texto normal y 3 a 1 para contornos esenciales y foco sobre su superficie en los temas claro y oscuro.

#### Scenario: Recorrido de teclado y voz

- **WHEN** se recorre la guía o los controles compartidos del producto por teclado
- **THEN** se percibe el foco y se puede operar y cerrar los ajustes sin ratón
- **AND** las etiquetas de las acciones de búsqueda, copia y selección contienen los textos visibles pertinentes

### Requirement: Preferencias de accesibilidad

La guía y la aplicación SHALL permitir activar de forma independiente mayor contraste, texto ampliado y reducción del movimiento, restablecer los ajustes y conservarlos localmente sin identificar a la persona.

#### Scenario: Elegir preferencias en cualquier pantalla

- **WHEN** se activan los ajustes en la guía, en el acceso o desde la apariencia del GRC
- **THEN** el efecto se aplica de inmediato, permanece al recargar o navegar en el mismo navegador y es compatible con los dos temas
- **AND** no se pierden los datos en edición, el foco de los controles ni las acciones en móvil

#### Scenario: Respetar el dispositivo

- **WHEN** se restablecen los ajustes o el navegador bloquea el almacenamiento
- **THEN** la interfaz sigue operativa y respeta la reducción de movimiento del dispositivo y los colores forzados
- **AND** si no es posible persistir un cambio se informa a la persona y se mantiene la preferencia en la página actual
