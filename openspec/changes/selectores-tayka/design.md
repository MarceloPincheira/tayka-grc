## Context

El inventario inicial cubre 228 selectores de valor único en 82 archivos Vue. Existen campos con grupos, valores numéricos, referencias, control por eventos y formularios serializados. La selección múltiple RACI ya utiliza el patrón visual solicitado. La arquitectura especifica Vue, Inertia, PrimeVue y los estilos de Tailwind.

## Goals / Non-Goals

- Compartir un menú con buscador para los campos actuales y futuros de todas las páginas, con los colores del sistema de diseño.
- Preservar los contratos nativos del campo cerrado, las reglas de cada módulo y la selección múltiple existente. Los cambios se limitan a la interfaz.

## Decisions

- Montar un componente Vue en la raíz de la aplicación que atienda los selectores simples por delegación, incluidos los que se insertan dinámicamente. Mantener el elemento de formulario como fuente de opciones, valor, validación y etiqueta evita reescribir cada enlace o duplicar los valores tipados.
- Sustituir el menú del navegador al activar el control. Usar un panel de búsqueda con lista de opciones y foco activo, una marca para la selección y filas de al menos 44 px. Presentar las etiquetas como texto y comprobar el estado de la opción al confirmar. Comunicar cambios por los eventos estándar del campo.
- Mostrar el panel en el diálogo activo o en el cuerpo de la página, fuera de etiquetas y de los eventos del formulario. Ajustar su posición al espacio disponible y retirar observadores al cerrar.

## Risks / Trade-offs

- El comportamiento predeterminado varía entre navegadores. Probar activación directa, táctil y con teclado, foco al cerrar, salida del diálogo, grupos y campos dinámicos.
- El editor tiene controles compactos y devuelve el foco al documento. Mantener tamaños y devolver el foco al selector antes de ejecutar acciones del formulario.
- Validar la paleta clara y oscura, los contrastes y el desbordamiento. La autoridad sobre opciones y operaciones sigue en el servidor.
