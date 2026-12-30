## 1. Clientes y orientación

- [x] 1.1 Probar y ampliar paquetes, clientes, autorización, revocación y disponibilidad remota.
- [x] 1.2 Probar y preparar configuración de escritorio, instalación CLI y servidor stdio.
- [x] 1.3 Probar y presentar clientes y guía web en la interfaz con comprobación en navegador.
- [x] 1.4 Documentar el uso, validar compatibilidad y registrar alcance y pendientes.

## Evidencia de validación

- TDD. Antes de implementar fallaron las pruebas por falta de paquetes, clientes admitidos, información remota y parámetros de instalación. Vitest detectó la ausencia de comandos y entradas del buscador. Playwright reprodujo la ausencia de descarga y detectó contraste transitorio al cambiar de aplicación.
- Servidor y transporte. Pest comprueba acceso al paquete, permisos, consentimiento, revocación independiente y disponibilidad de OAuth. Node comprueba argumentos, llavero simulado, destino, autorización y conservación de un registro anterior. Se verificó el registro real de la CLI en un directorio temporal aislado y el inicio del protocolo de ambos ZIP contra la instalación local.
- Alcance de seguridad. Se ejercitaron la denegación al retirar acceso, los permisos por aplicación y la exclusión de secretos en los paquetes. El inicio de sesión externo, la distribución firmada y la conectividad de cada espacio requieren validación del titular. No se habilitó ningún acceso remoto con estas pruebas.
