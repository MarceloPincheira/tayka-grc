# Instrucciones para Tayka GRC

- Preferencia del propietario: trabajar este proyecto con Astra 6.3 Ultra, salvo que indique otra cosa. Si el entorno no permite seleccionar o verificar ese modelo, informarlo; no afirmar que la preferencia está aplicada sin poder comprobarlo.
- El proyecto es una aplicación real y completa. Los hitos y el orden de implementación no reducen las 28 funciones acordadas a una demo o un MVP.
- Usar `GRC-alcance-funcional.md` y `Tayka-GRC-arquitectura.md` como fuentes del proyecto y registrar las decisiones que permanecen abiertas.
- Usar Tailwind CSS para los estilos e integrarlo con PrimeVue de forma compatible. Consultar `docs/sistema-diseno.md` y reutilizar los componentes de `resources/js/Design` al crear o modificar interfaces.
- Validar la seguridad del proyecto con OWASP Top 10, MITRE ATT&CK y CIS Controls, documentando alcance, evidencia y pendientes.
- Ejecutar Larastan en el contenedor antes de cada commit mediante el hook del proyecto; mantener la misma comprobación en CI cuando se configure el pipeline.
