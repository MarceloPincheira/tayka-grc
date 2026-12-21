# Apariencia de Tayka GRC

## Alcance y decisiones

La elección personal se ofrece en la cabecera y en [Mi perfil](http://localhost:8080/perfil). El valor inicial es **Sistema** para las cuentas nuevas y las existentes. Cada dispositivo resuelve la apariencia localmente. Los cambios del sistema operativo no escriben en la base. Una pestaña que ya está abierta en otro equipo recupera el cambio al recargar o volver a entrar.

La [guía](../../../docs/sistema-diseno.md) mantiene su selector independiente. Las pantallas de acceso siguen el sistema. Se conserva el blanco para leer los códigos QR y la presentación de impresión de los documentos.

## Secuencia de las pruebas

1. Se validaron los [escenarios](specs/apariencia-personal/spec.md) antes de implementar. Las pruebas iniciales de servidor encontraron la ruta ausente y la falta de la preferencia en las propiedades compartidas. Vitest falló al importar el servicio de apariencia y Playwright detectó la falta del selector y de la resolución automática en el acceso.
2. Las pruebas de contraste detectaron avisos condicionales con colores sin equivalente oscuro, incluido el fondo del mensaje global de validación. Se aplicaron las parejas de colores del sistema de diseño.
3. En escritorio se reprodujo que el selector del perfil quedaba fuera de la primera pantalla a 1280 × 720. Se colocó bajo la foto de perfil y se comprobó la visibilidad de las tres opciones.
4. Antes de corregirlos, se reprodujeron el selector inactivo al completar la configuración inicial del segundo factor, el aviso perdido al cerrar el menú durante un fallo y la escritura en la sesión de otra pestaña. La petición desactualizada recibió 200 antes del cambio. Ahora devuelve 409 y pide recargar.
5. Se añadieron pruebas de regresión posteriores con datos sintéticos para el radar, los contadores del panel y el editor de tablas.

## Seguridad y límites de la revisión

Se aplicaron los criterios de la [matriz de seguridad del proyecto](../desarrollo-completo-tayka-grc/seguridad-validacion.md) al cambio de apariencia.

| Alcance | Evidencia local | Pendientes |
| --- | --- | --- |
| OWASP A01, MITRE ATT&CK T1078 y CIS Controls 6 | [Pest](../../../tests/Feature/Identity/ProfileThemeTest.php) cubre invitado, segundo factor pendiente, identidad enviada por el cliente, sesión revocada, cuenta inactiva y vencida. El actor proviene de la sesión. El guardado de la interfaz compara su marca de sesión y la acción vuelve a verificar la cuenta bajo bloqueo. | Comprobar la configuración real de sesión y cookies en el entorno de despliegue. |
| OWASP A09, T1565 y CIS Controls 8 | La [acción](../../../app/Identity/Actions/UpdateProfile.php) registra el valor anterior y el nuevo en la misma transacción. Las pruebas verifican que repetir la elección o rechazarla no produce un cambio exitoso en la bitácora. | Validar la retención y supervisión de la bitácora en operación. |
| CIS Controls 16 | [Vitest](../../../tests/frontend/appearance.test.ts) cubre el sistema, los errores y las respuestas tardías. [Playwright](../../../tests/browser/appearance.spec.ts) comprueba cambios de cuenta y preferencia en un navegador aislado. Se usan identidades sintéticas y bases de pruebas. | Queda pendiente la revisión manual en otros motores de navegador y con tecnologías de asistencia. |

## Reproducción

Aplicar las migraciones habituales y compilar los recursos. Ejecutar las [comprobaciones locales](../../../README.md#comprobaciones-locales) con las bases aisladas. Recrear `test-web` antes de repetir la suite de navegador, ya que el ingreso consume códigos de prueba. Para el panel, editor y radar con datos sintéticos ejecutar `sh bin/review-ux`.

## Resultado local

- Pest pasó 368 pruebas con 9743 aserciones, incluidas 14 de preferencia personal. Vitest pasó 152 pruebas en 19 archivos. Pint, Larastan, la comprobación de tipos y la compilación finalizaron correctamente.
- La suite general de Playwright pasó 159 pruebas. Se omitió en móvil la comprobación exclusiva de los destinos de escritorio. El recorrido de selección, persistencia y cambio de cuenta pasó en ambos tamaños.
- En Chromium a 1280 × 720, axe revisó el contraste oscuro en los 26 destinos del menú, el perfil, la búsqueda, el selector y el diálogo de responsabilidades. Se verificó que las opciones del perfil caben en la primera pantalla.
- La revisión independiente con ejemplos pasó 10 recorridos. Se omitieron las tres repeticiones móviles de pruebas exclusivas de escritorio. El panel mantuvo los contadores de la matriz y las cifras del análisis GAP. El radar cambió de color en ambos sentidos y el editor mantuvo el contenido de una tabla sin guardar.
- Vite avisa que los paquetes de la aplicación y del editor superan los 500 kB minificados. También señala que la campana de notificaciones se importa tanto directa como dinámicamente.
