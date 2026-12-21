## ADDED Requirements

### Requirement: Comparación reversible y aislada
La guía de Tayka GRC SHALL permitir comparar el modo claro y el oscuro únicamente dentro de /diseno.

#### Scenario: Alternar con teclado
- **WHEN** la persona abre la guía sin tema y activa el botón «Modo oscuro» mediante el teclado
- **THEN** pasa de claro a oscuro, el botón conserva el foco e indica su estado pulsado y se mantienen la sección, los datos introducidos y el desplazamiento

#### Scenario: Compartir y volver al tema claro
- **WHEN** se abre /diseno?tema=oscuro con el fragmento de una sección y se navega a otra
- **THEN** la guía se mantiene oscura y al volver a claro se retira el parámetro conservando la sección y otros parámetros

#### Scenario: Salir de la guía
- **WHEN** se abandona la vista previa o se abre otra página de Tayka GRC
- **THEN** la aplicación conserva su presentación clara y la guía no persiste una preferencia global

### Requirement: Lectura coherente de componentes y datos
La guía SHALL presentar todas las secciones en ambos temas con foco visible, texto normal con contraste mínimo 4.5 a 1 y estados distinguibles mediante señales adicionales al color.

#### Scenario: Recorrer los ejemplos
- **WHEN** se recorren las secciones en oscuro, se abren diálogos y se consultan campos, tablas, avisos, gráficos y la matriz de riesgos
- **THEN** superficies, texto, estados y superposiciones adoptan la paleta oscura sin desbordar el ancho de página y se conservan las alternativas de texto

#### Scenario: Consultar y descargar colores
- **WHEN** se cambia el tema en las muestras o en un gráfico y se descargan los tokens
- **THEN** la página y el archivo reflejan el tema visible, con tayka-grc-tokens-oscuro.json y theme dark en oscuro y la descarga original tayka-grc-tokens.json en claro
