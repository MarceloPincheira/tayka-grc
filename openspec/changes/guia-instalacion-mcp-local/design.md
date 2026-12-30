## Context

El proceso local necesita rutas del equipo de quien instala, el origen validado de Tayka GRC y autorización personal. La verificación inicial de ChatGPT Desktop solo imprime los valores.

## Goals / Non-Goals

Guiar en escritorio y móvil desde la selección del cliente hasta comprobar las herramientas. Se conservan los paquetes y la frontera entre el acceso local y el remoto. No se instalará software a distancia.

## Decisions

- Un selector por aplicación y pasos numerados separan escritorio, terminal y web. El sistema de diseño aporta botones, estados de copia y contraste.
- Reutilizar la validación de origen antes de preparar comandos y mostrar rutas reales únicamente desde el instalador del usuario. Claude Desktop toma el servidor de la extensión.
- Guardar el registro y autorizar son operaciones distintas. En terminal el instalador requiere consentimiento antes de registrar la configuración.

## Risks / Trade-offs

Las etiquetas de las aplicaciones externas pueden cambiar. Se incluyen los nombres de los campos de escritorio y enlaces oficiales en la documentación. Revisar la guía en las versiones que use cada organización sigue siendo una tarea de despliegue.

La revisión acotada de OWASP A01 y A03, MITRE ATT&CK T1078 y CIS 6 y 16 se apoya en las pruebas de destino, consentimiento y exclusión de secretos. El código de autorización y las políticas permanecen intactos.

## Verification

- En Node las tres comprobaciones nuevas fallaron al buscar el campo de lanzamiento y la ayuda posterior a la verificación de destino. Después pasaron las 15 pruebas de `tests/connector/local.test.mjs` con servidores de prueba, navegador y gestor de credenciales simulados en los casos de autorización.
- En Playwright ambos tamaños mostraban dos descargas a la vez antes del cambio. Después, `tests/browser/conectores-chatgpt.spec.ts` verificó una guía por aplicación, el orden de los campos, la separación del acceso remoto, el ancho y la accesibilidad. La alineación de columnas se refinó tras la inspección de capturas.
- La instalación sobre clientes de escritorio reales y el canje de credenciales del titular quedan fuera de estas pruebas automatizadas.
