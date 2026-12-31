# Verificación de accesibilidad de Tayka GRC

El [diagnóstico y las instrucciones de revisión](../../../docs/accesibilidad.md) incluyen los valores de contraste, las fuentes de Google y WCAG, ejemplos y los límites de las comprobaciones.

## Ciclos TDD

- Las pruebas de iniciales de riesgo y los recorridos de matrices y gráficos fallaron antes de añadir identificadores de banda, leyendas, descripciones y referencias a las tablas.
- Las pruebas de nombres, lectura de muestras y navegación de la guía y la aplicación detectaron que algunas etiquetas no incluían el texto visible, que las muestras se recortaban y que faltaba una marca independiente del color.
- Dos casos de contraste fallaron con los contornos iniciales. Seis recorridos de preferencias entre escritorio y móvil fallaron antes de incorporar los ajustes. Tras implementar los cambios en los componentes compartidos y las vistas se repitieron las pruebas en verde.

## Regresión posterior

- En los contenedores pasaron 447 pruebas Vitest, la comprobación de tipos y la compilación. En Playwright pasaron 76 casos de guía, preferencias, accesibilidad y selectores, y 22 de acceso, apariencia, navegación, riesgos, madurez y RACI. Los recorridos incluyen mediciones con axe, teclado, escritorio y móvil. Se corrigió el recorte del título de la cabecera a 1024 y 1280 píxeles y se esperó la aparición del botón de navegación móvil antes de accionarlo.
- Se revisó la matriz de ejemplo en Chromium con emulación de protanopía, deuteranopía, tritanopía y acromatopsia a 1280, 390 y 320 píxeles. En los dos tamaños pequeños se activaron la ampliación y el contraste. Se comprobó que las 25 marcas quedaban dentro de sus celdas en cada variante. Al revisar visualmente las capturas, la cifra y la inicial seguían permitiendo identificar el nivel en escala de grises.
- Se verificaron también los dos temas, el restablecimiento sin cambiar el tema, la reducción de movimiento, los colores forzados, el rechazo del almacenamiento y la conservación del contenido en edición.

## Seguridad y alcance

Se revisó la interfaz frente a OWASP A01 y A03, MITRE ATT&CK T1059.007 y CIS Control 16. Las preferencias solo modifican la presentación. El lector local acepta únicamente tres indicadores booleanos conocidos, sin HTML ni código dinámico, identidad, permisos ni datos de negocio. No se agregaron rutas ni cambios de autorización. Se verificó la cadena de 5348 eventos de la base efímera con su comprobante previo a los recorridos.

La revisión cubre la interfaz modificada y los recorridos descritos. Quedan pendientes las pruebas con personas usuarias de tecnologías de asistencia en equipos físicos, la revisión del conjunto de documentos exportados y la evaluación integral de seguridad y conformidad.
