# Accesibilidad visual y de teclado en Tayka GRC

La revisión detectó dos barreras principales. Al perder la percepción del color, las bandas baja y media de riesgo resultaban difíciles de distinguir. En el tema claro, el contorno de algunos campos se confundía con el fondo. Las correcciones se aplican de forma predeterminada en los componentes compartidos. Cada persona también puede ajustar la presentación.

## Cambiar la presentación

- Antes de iniciar sesión, pulsa **Accesibilidad** sobre el formulario. En la [guía local](http://localhost:8080/diseno), usa el botón **Accesibilidad** de la cabecera.
- Dentro de la aplicación, abre **Apariencia → Accesibilidad** junto a la campana. También puedes ir a **Mi perfil → Datos y foto → Apariencia → Accesibilidad**.
- Con teclado, usa Tab para desplazarte, Intro para abrir el botón y Espacio para marcar o desmarcar cada casilla. Escape cierra el diálogo o menú y devuelve el foco al botón de apertura.

![Menú Apariencia con las opciones Mayor contraste, Texto ampliado y Reducir movimiento](manual/imagenes/accesibilidad.png)

| Ajuste | Efecto inmediato |
| --- | --- |
| **Mayor contraste** | Refuerza el contraste de textos y campos en ambos temas. Amplía el contorno de foco a 3 px y subraya los enlaces del contenido principal. |
| **Texto ampliado** | Lleva el tamaño base al 112,5 % y ajusta también las etiquetas pequeñas. Puedes seguir usando el zoom del navegador. |
| **Reducir movimiento** | Desactiva animaciones y transiciones CSS y evita el desplazamiento suave. |

Puedes combinar los tres ajustes. **Restablecer ajustes** desactiva estas opciones y conserva el tema de la cuenta. Si el dispositivo solicita reducir el movimiento o fuerza sus propios colores, la interfaz sigue respetando esas preferencias.

El [gestor de preferencias](../resources/js/Design/accessibility.ts) guarda tres valores de sí o no en el almacenamiento local del navegador. Las pestañas del mismo sitio y perfil de navegador comparten la selección. Si cambias de equipo, navegador o dirección de acceso, tendrás que elegirla allí. En un equipo compartido, la selección permanece al cambiar de cuenta. Si el navegador bloquea el almacenamiento, aparece un aviso y los cambios se mantienen en la página actual.

## Hallazgos y correcciones

### Interpretar el riesgo sin distinguir los colores

Los fondos de las dos primeras bandas tienen una relación de contraste entre sí de aproximadamente 1,01 a 1 en claro y 1,07 a 1 en oscuro. Estas cifras explican su parecido en escala de grises. El criterio de [uso del color de WCAG 2.2](https://www.w3.org/TR/WCAG22/#use-of-color) exige otra forma de transmitir la información.

En las matrices de la guía, el panel y la evaluación, cada celda con banda muestra una inicial junto a la cifra. La [leyenda](../resources/js/Design/TRiskBandLegend.vue) relaciona la inicial con el nombre y el rango del método. **B** significa bajo, **M** medio o moderado, **A** alto, **C** crítico y **E** extremo cuando corresponde. Usa la leyenda de cada matriz. La banda del cruce entre probabilidad e impacto puede diferir del nivel del puntaje evaluado con otros factores. Las escalas sin bandas conservan sus valores sin añadir una clasificación.

El [gráfico de cobertura](http://localhost:8080/diseno#graficos) distingue las series mediante trazos y marcadores y muestra los valores en una tabla. En el radar de madurez, abre **Tabla de niveles del radar** para comparar por control el nivel actual, el proyectado, el objetivo y la brecha. El guion indica una proyección ausente.

### Reconocer campos y recorrerlos con teclado

El antiguo borde claro `slate-300` alcanzaba aproximadamente 1,49 a 1 sobre blanco. Los [estilos compartidos](../resources/css/accessibility.css) separan el contorno esencial de los campos (`border-control`) del separador decorativo (`border-line`). La tabla muestra el menor contraste calculado para el contorno frente a las superficies `white`, `soft` y `selected` de cada paleta.

| Tema | Contorno habitual | Mínimo | Con mayor contraste | Mínimo |
| --- | --- | --- | --- | --- |
| Claro | `#657D8B` | 3,84 a 1 | `#354D59` | 7,32 a 1 |
| Oscuro | `#88A6B6` | 4,28 a 1 | `#C6DCE8` | 8,55 a 1 |

Las cifras se redondean solo para mostrarlas. Para cada combinación nueva, comprueba al menos 4,5 a 1 para texto de tamaño normal y 3 a 1 para límites esenciales e indicadores de foco sobre la superficie adyacente. Las [pruebas de contraste](../tests/frontend/contrast.test.ts) comprueban parejas de la paleta base. Consulta las recomendaciones de Google sobre [color y contraste](https://web.dev/learn/accessibility/color-contrast/) y los criterios de [contraste del texto](https://www.w3.org/TR/WCAG22/#contrast-minimum) y [contraste no textual](https://www.w3.org/TR/WCAG22/#non-text-contrast).

El foco se identifica con un contorno ajustado al control o con una línea bajo toda la fila de búsqueda de un menú. Las [reglas de foco en campos y buscadores](sistema-diseno.md#foco-en-campos-y-buscadores) explican cómo distinguir la escritura de las acciones auxiliares. Una barra señala el destino actual en la navegación. Los botones pulsados y las opciones seleccionadas cuentan con marcas adicionales. En la guía, los nombres de las acciones de copia y búsqueda incluyen el texto visible pertinente para facilitar el control por voz. Al añadir componentes, comprueba el [foco](https://web.dev/learn/accessibility/focus), la [coincidencia de etiqueta y nombre](https://www.w3.org/TR/WCAG22/#label-in-name) y la [reducción del movimiento](https://web.dev/learn/accessibility/motion).

## Cómo repetir la revisión

1. Abre la [matriz de ejemplo](http://localhost:8080/diseno#riesgos) y compara las iniciales con la leyenda en claro y oscuro. En el panel de renderizado de [Chrome DevTools](https://developer.chrome.com/docs/devtools/rendering/apply-effects), simula protanopía, deuteranopía, tritanopía y acromatopsia. Comprueba que puedes distinguir cada nivel y leer cada cifra.
2. Escribe en un campo de la [guía de formularios](http://localhost:8080/diseno#formularios). Activa los tres ajustes con teclado, cierra el diálogo y comprueba el foco y el valor del campo. Repite en una pantalla estrecha con un filtro de la matriz RACI y comprueba que puedes abrir y cerrar el selector.
3. Recarga la página, verifica la selección y restablécela desde el perfil. Prueba también con colores forzados, movimiento reducido y almacenamiento bloqueado.

Las [pruebas de preferencias](../tests/browser/accesibilidad.spec.ts), [matrices](../tests/browser/matrices-accesibles.spec.ts) y [nombres accesibles](../tests/browser/design-nombres.spec.ts) cubren recorridos concretos de la web. Las simulaciones aproximan algunas diferencias de percepción. Quedan pendientes la evaluación con personas con distintas capacidades visuales, lectores de pantalla y control por voz en dispositivos reales, así como la revisión integral de las pantallas y los documentos exportados. Esta revisión parcial sigue la [guía de evaluación manual de Google](https://web.dev/learn/accessibility/test-manual) y no acredita conformidad completa con WCAG 2.2.
