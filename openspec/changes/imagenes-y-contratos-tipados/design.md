## Context

Las dependencias empaquetadas con las herramientas tienen un ciclo distinto al de los archivos de bloqueo del proyecto. Las reglas del análisis estático son comunes al hook y a la CI.

## Goals / Non-Goals

Reducir los paquetes a los necesarios, actualizar componentes compatibles y precisar tipos, sin migrar datos ni alterar permisos, rutas o respuestas. Se mantiene el uso de Chromium para Playwright.

## Decisions

1. Verificar los artefactos de Compose de forma aislada y registrar identificador y plataforma. Preferir imágenes mantenidas y actualizaciones del paquete completo. Mantener el navegador compatible con la dependencia bloqueada. Evitar exclusiones de avisos y ediciones de dependencias internas.
2. Mantener una sola configuración de Larastan. Usar tipos nativos donde sean compatibles y PHPDoc preciso para colecciones, estructuras de datos y tipos genéricos. Compartir definiciones repetidas cuando mejoren la lectura. Conservar tipos abiertos solo para valores realmente heterogéneos.
3. Probar en bases desechables antes de considerar terminado el cambio. La revisión de dependencias se limita a paquetes de imágenes locales y no contacta servicios de clientes.

## Risks / Trade-offs

La actualización de npm 11.21.3 a 12.2.3 conserva tar 7.5.22. Se usará Bun como instalador con el archivo de bloqueo de npm congelado y sin scripts de instalación. Node 24 seguirá ejecutando los scripts. El navegador usará su propio Node, con la versión de Playwright del archivo de bloqueo y sin el gestor npm ni los dos paquetes de GStreamer ajenos a Chromium. El control de CI debe seguir revisando el archivo de bloqueo de npm.

El catálogo de avisos cambia. Un resultado solo identifica las imágenes evaluadas y la fecha de consulta. Si una dependencia no dispone de una corrección compatible, documentar la decisión pendiente sin descartarla. Los contratos anotados deben corresponderse con el contenido real de las consultas y sus consumidores.
