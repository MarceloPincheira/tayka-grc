## Context

La plantilla ya define logoPosition, logoAlign y logoWidth. Se aplican a un logo corporativo único. El editor del cuerpo tiene su propio tratamiento para imágenes insertadas.

## Goals / Non-Goals

Editar la posición desde la hoja, mantener las coordenadas lógicas en distintos tamaños de página y proteger los permisos del grupo. Se conserva la edición de imágenes del cuerpo. Queda fuera la colocación absoluta por píxeles en una página concreta.

## Decisions

- Reutilizar logoPosition (header, footer, before, after), logoAlign (left, center, right) y logoWidth (entero de 40 a 320 px). Añadir logoPlacement opcional con valor predeterminado above. En header y footer admite above, below o beside. Beside requiere left o right. Al centrar un logo en línea se vuelve a above. Las demás zonas usan above. La plantilla permite none desde los ajustes del OSI.
- Permitir en page_sections únicamente las cuatro claves del logo además de las ya autorizadas. Validar la combinación resultante. Una copia solo puede mover un logo incluido en el diseño, sin ocultarlo, sustituirlo o cambiar el original. Restaurar recupera las cuatro propiedades de la revisión base, independientemente del texto. Persistir solo diferencias y tratar la ausencia de logoPlacement como above.
- Facilitar a gestores de procedimientos autorizados la imagen de presentación de sus modelos con logo, con la misma protección que el catálogo y sin acceso de administración. La imagen de origen, los avisos corporativos y las demás versiones conservan sus controles.
- En Word y PDF componer la fila reservando espacio para texto y logo. Mantener los campos de paginación, proporciones, márgenes y compatibilidad con diseños anteriores. En Markdown con plantilla conservar zona, orden, ancho y alineación. Si el lector no permite columnas, la disposición en línea puede aparecer apilada.

## Risks / Trade-offs

Ofrecer controles de teclado además del arrastre. La página es continua y el PDF sigue siendo la referencia de impresión. El ajuste libre de coordenadas y el ajuste de texto alrededor de objetos flotantes quedan abiertos.

## Evidencia de implementación

- Antes de implementar, las pruebas de plantillas rechazaban la nueva posición, perdían la configuración por copia y dejaban al gestor autorizado sin imagen de presentación. Las pruebas de PDF mostraron que el logo permanecía encima del texto incluso al pedir otra distribución.
- Vitest detectó la pérdida de los cuatro ajustes al calcular las diferencias. Playwright reprodujo la ausencia del selector de zona al editar el encabezado.
- Como regresión se comprobó la ubicación del logo respecto a la paginación en el PDF, la estructura de las celdas en Word y el orden de los elementos en Markdown. La prueba de navegador incluye teclado, arrastre, restauración y revisión de contraste después de la transición al tema oscuro. La [guía de Biblioteca](../../../docs/gestion-documental.md#mover-el-logo-en-la-hoja) detalla el uso y los límites.
