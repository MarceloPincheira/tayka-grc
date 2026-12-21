## Context

Cada instalación comparte un SGSI. La ficha del grupo puede existir antes de nombrar la primera sociedad. La biblioteca conserva la fuente y las emisiones de cada estado. Un documento Word subido y una copia Word generada tienen propósitos distintos.

## Goals / Non-Goals

Un único ajuste en Organización aplica a todas las sociedades. Los originales, la consulta en pantalla, PDF y la distribución histórica se conservan. El cambio se limita a las copias descargables.

## Decisions

- Identity conserva una fila con revisión, configuración y PNG privado cifrado en PostgreSQL. Validar antes de decodificar, recodificar con GD y limitar el lado mayor a 1024 px. Aplicar la orientación del JPEG antes de descartar metadatos, nombres y originales. Revalidar el rol y la revisión en la transacción.
- Un diálogo permite comparar posiciones sobre una hoja clara. El ancho en px se traslada proporcionalmente a Word a 96 ppp. Si la altura supera 320 px se reducen ambas dimensiones.
- Incorporar la imagen en el DOCX y distinguir cada emisión por la presentación utilizada. Una clave vacía conserva la compatibilidad con emisiones previas. Verificar la presentación antes de confirmar la emisión.
- La descarga de Markdown identificado utiliza una imagen PNG codificada en el propio archivo mediante HTML, sin rutas ni solicitudes remotas. Conservar la descarga sin parámetro y el Markdown del ZIP como fuentes exactas. Comunicar la disponibilidad al lector autorizado mediante un indicador, sin incluir la imagen en las propiedades de la página.
- Las pruebas usan imágenes sintéticas y bases aisladas. El índice de emisiones incluye la huella de presentación. Las emisiones previas siguen disponibles con la huella vacía. Si ya hay emisiones con logo se bloquea la reversión de ese índice para conservar el historial.

## Risks / Trade-offs

Algunos lectores Markdown bloquean imágenes integradas en HTML. La copia Word conserva el diseño en esos casos. El tamaño de la copia Markdown aumenta con la imagen. Las descargas ya entregadas permanecen intactas. Queda abierta la extensión futura a PDF si se solicita.
