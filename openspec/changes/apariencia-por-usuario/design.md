## Context

El propietario aprobó la vista previa de modo-oscuro-sistema-diseno. La guía aplica variables de Tailwind en la raíz y lee los colores efectivos para muestras y gráficos. Las páginas autenticadas comparten Layout.vue y las propiedades de Inertia. La preferencia forma parte de la cuenta personal.

## Goals / Non-Goals

Aplicar los tres modos en el producto conservando el contenido, los permisos y el aislamiento de cuentas. Conservar la guía como comparador local y los documentos exportados con su presentación de impresión.

## Decisions

- Añadir users.theme con valores system por defecto, light o dark. Compartir auth.theme solo con el actor autorizado. PATCH /perfil/tema recibe únicamente theme, valida el DTO, consulta la política de perfil y registra los cambios efectivos en una transacción. La respuesta JSON confirma el valor al selector sin reenviar el formulario del módulo.
- Ofrecer Apariencia en la cabecera y en Mi perfil. Mantener la última elección confirmada ante fallos y evitar escrituras paralelas. El estado de la cuenta vive en el servidor. No guardar una preferencia global en el navegador.
- Enviar desde la interfaz una marca aleatoria de sesión en la cabecera X-Theme-Context. Si la pestaña pertenece a otra sesión, devolver 409 antes de guardar. La marca permite detectar cambios de sesión y carece de privilegios. El servidor identifica al actor por su sesión autenticada.
- Resolver el color inicial en Blade antes del montaje, actualizar la raíz del documento desde Vue y escuchar prefers-color-scheme. Cubrir diálogos y componentes de PrimeVue a través de la misma raíz. Mantener independiente el selector de la guía.
- Usar las variables aprobadas del sistema de diseño. Distinguir fondos de paneles, superficies inversas y texto sobre acento. Al cambiar, repintar el radar con las mismas series y valores.

## Risks / Trade-offs

Las propiedades de navegación anteriores pueden contener una elección antigua. Comprobar el historial, los cambios de identidad y la recarga. Las clases de blanco y tinta pueden invertir el contraste de la barra y los botones. Verificarlo con axe y capturas de escritorio.

## Migration Plan

Aplicar la migración aditiva antes de servir la versión nueva y compilar los recursos. La reversión recupera el cliente anterior y retira la columna mediante la migración inversa, lo que eliminaría las preferencias guardadas.

## Open Questions

Se adopta Sistema como valor inicial para cuentas nuevas y existentes. La sincronización entre equipos se realiza al abrir una nueva sesión o actualizar la página. No se requiere un canal de actualización remota en tiempo real.
