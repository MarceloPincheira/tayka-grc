# Validación del modo oscuro de la guía de Tayka GRC

## Alcance visual

La propuesta usa la guía local y datos de ejemplo. Para revisar el cambio, abre [la matriz oscura](http://localhost:8080/diseno?tema=oscuro#riesgos), selecciona una celda y alterna el tema desde la cabecera. La proyección se conserva. Compara también [la tabla](http://localhost:8080/diseno?tema=oscuro#tablas) y [el gráfico](http://localhost:8080/diseno?tema=oscuro#graficos). El despliegue en los módulos queda pendiente de la validación del propietario.

Se usó UI UX Pro Max para comparar alternativas de estilo, jerarquía de superficies y lectura de datos. Se mantuvieron los tipos y los iconos de Tayka GRC. El contraste calculado sobre el fondo de panel es de 13,96 a 1 para el texto principal, 7,71 a 1 para el secundario y 9,08 a 1 para los enlaces de marca.

## Pruebas de regresión

- Antes de implementar, Vitest detectó que faltaba la paleta y Playwright falló en los cinco recorridos iniciales por la ausencia del selector y la muestra oscura.
- Se reprodujo un recorte del pie de navegación y del nombre de la sección a 1280 × 720. La comprobación de escritorio también cubre 1024 y 1440 píxeles de ancho.
- Se reprodujo el retorno al tema inicial al seguir un enlace de sección después de usar el selector. La prueba incluye ambos sentidos y conserva otros parámetros en la URL.
- [Vitest](../../../tests/frontend/contrast.test.ts) comprueba los pares de texto y los bordes de los campos. [Playwright](../../../tests/browser/design-theme.spec.ts) comprueba teclado, desplazamiento, ejemplos, descarga y navegación. La revisión de contraste mediante axe abarca las 13 secciones y el diálogo de eliminación. La comprobación visual de escritorio incluye muestras, tabla, formulario, gráfico, matriz y diálogo.
- La revisión automática cubre Chromium y los estados probados. Queda pendiente revisar otros navegadores, tecnologías de asistencia y los módulos reales cuando se decida extender el tema.

## Resultado local

Pasaron las 65 pruebas finales de navegador de la guía y la barra de navegación, las 142 de Vitest y las 354 de Pest. Pint, la comprobación de tipos y la compilación terminaron correctamente. Vite mantiene un aviso por el tamaño del paquete del editor Markdown.

En la ejecución general previa al último ajuste de enlaces pasaron 153 de 154 pruebas de Playwright. Falló la espera del aviso de cancelación de 2FA. El caso completo pasó al repetirlo por separado con cuentas de prueba regeneradas. No se modificó la autenticación.

## Alcance de seguridad

| Referencia | Evidencia y límite |
| --- | --- |
| OWASP Top 10 A01, MITRE ATT&CK T1190 | [DesignRoutesTest](../../../tests/Unit/DesignRoutesTest.php) verifica que la guía queda fuera de las rutas de producción. [DesignTest](../../../tests/Feature/DesignTest.php) verifica la ausencia de usuarios y datos de autenticación en la vista de ejemplo. |
| MITRE ATT&CK T1565 | El cambio de tema modifica la vista previa en el cliente. La selección se representa con un valor fijo en la URL. Las pruebas de la guía comprueban que las decisiones de ejemplo se mantienen locales. |
| CIS Controls 16.8 y 16.12 | Se usaron contenedores y bases de pruebas aisladas. Se mantiene la revisión de autorización y de exposición en el despliegue descrita en la [matriz de seguridad](../desarrollo-completo-tayka-grc/seguridad-validacion.md). |

La revisión se limita a la interfaz y las rutas de la guía. La persistencia de preferencias de la cuenta queda fuera de este cambio.
