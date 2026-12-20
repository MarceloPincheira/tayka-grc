# Instrucciones para Tayka GRC

- Preferencia del propietario: trabajar este proyecto con Astra 6.3 Ultra, salvo que indique otra cosa. Si el entorno no permite seleccionar o verificar ese modelo, informarlo; no afirmar que la preferencia está aplicada sin poder comprobarlo.
- Consultar la cuota semanal de Codex antes de iniciar agentes y periódicamente durante el trabajo. Cuando quede un 35 % o menos, detener todos los agentes de Tayka GRC, incluido el principal, e informar al propietario. Comunicar este límite a cada agente que se active. Si el entorno no permite leer la cuota, avisar de la limitación sin atribuirle un porcentaje estimado.
- El proyecto es una aplicación real y completa. Los hitos y el orden de implementación no reducen las 28 funciones acordadas a una demo o un MVP.
- Usar `GRC-alcance-funcional.md` y `Tayka-GRC-arquitectura.md` como fuentes del proyecto y registrar las decisiones que permanecen abiertas.
- Usar Tailwind CSS para los estilos e integrarlo con PrimeVue de forma compatible. Consultar `docs/sistema-diseno.md` y reutilizar los componentes de `resources/js/Design` al crear o modificar interfaces.
- Validar la seguridad del proyecto con OWASP Top 10, MITRE ATT&CK y CIS Controls, documentando alcance, evidencia y pendientes.
- Ejecutar Larastan en el contenedor antes de cada commit mediante el hook del proyecto; mantener la misma comprobación en CI cuando se configure el pipeline.

## Confidencialidad de los clientes

- Nunca incluir nombres ni datos de clientes reales en el código, los comentarios, las pruebas ni la documentación de Tayka GRC. La regla también abarca OpenSpec, ejemplos, migraciones, datos de prueba, capturas, nombres de archivos y mensajes de commit.
- Si el usuario aporta un caso real, extraer únicamente la regla de negocio y expresarla de forma genérica. Usar exclusivamente nombres ficticios y datos sintéticos que impidan identificar al cliente, incluso al combinar varios detalles.
- Antes de cada commit, revisar los cambios preparados y el mensaje para comprobar que cumplen esta regla.

## Construcción

- Primero definir el comportamiento y los criterios de aceptación en OpenSpec. Después aplicar TDD, escribir las pruebas y comprobar que fallan por el comportamiento pendiente antes de implementarlo. Implementar lo necesario, volver a ejecutar las pruebas y refactorizar con ellas en verde. Si cambia el alcance, actualizar primero la especificación. Distinguir las pruebas de regresión posteriores de los ciclos TDD comprobados.

- Trabajar por capacidad en el monolito Laravel. El Controller identifica al actor, valida un DTO de Spatie Laravel Data cuando hay una entrada estructurada y devuelve una respuesta de Inertia. Seleccionar los campos públicos de salida. Nunca aceptar del cliente la identidad del actor.
- Consultar la Policy de acción, recurso, empresa, alcance y vigencia en el servidor y repetirla al ejecutar trabajos o descargar archivos. Las vistas y los filtros no conceden privilegios.
- Las Actions coordinan transacciones de negocio y bitácora. Reutilizar reglas en servicios. Publicar avisos idempotentes después de confirmar la operación.
- Usar modelos Eloquent, relaciones y scopes para consultas de dominio. Extraer las agregaciones o consultas complejas a Query Objects. Evitar un repositorio general sobre Eloquent.
- Mantener pruebas de aceptación en Pest para cada flujo y sus denegaciones, Vitest para lógica de interfaz y Playwright para recorridos. Ejecutar en contenedores con bases aisladas los [comandos de calidad](README.md#comprobaciones-locales).
- Consultar el cambio con `.tools/openspec instructions apply --change desarrollo-completo-tayka-grc --json`. Confirmar los criterios antes de marcar una tarea y validar con `.tools/openspec validate desarrollo-completo-tayka-grc --strict --no-interactive`.
