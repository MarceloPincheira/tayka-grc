# Seguridad de Tayka GRC: matriz de validación

Esta matriz aplica al diseño, código, suministro y operación de Tayka GRC. Es independiente del módulo de CIS que las organizaciones usuarias utilizan para gestionar sus propios controles. **Todos los elementos están pendientes**: los resultados y evidencias descritos son previstos y no indican pruebas ejecutadas, implementación, certificación ni cumplimiento. Los responsables son roles propuestos para asignación posterior; los detalles de infraestructura y operación se definirán antes del despliegue.

Para cada ejecución, registrar versión y entorno, fecha, responsable, resultado, enlace a evidencia y acciones pendientes. Revisar la matriz con cada cambio relevante, al incorporar una amenaza o dependencia y antes de una entrega. Las pruebas se ejecutan en entornos y con datos de prueba autorizados.

## OWASP Top 10:2025

| Categoría | Control y prueba prevista | Evidencia esperada | Estado |
| --- | --- | --- | --- |
| A01 Control de acceso | Probar recursos, búsquedas, exportaciones y trabajos fuera de alcance, así como rechazo de destinos externos no autorizados. | Resultado de pruebas de autorización y revisión de destinos. | Pendiente |
| A02 Configuración incorrecta | Comprobar configuración de servicios, modo de depuración, secretos y exposición de paneles administrativos. | Lista de revisión de configuración y resultado automatizado. | Pendiente |
| A03 Fallos en cadena de suministro | Inventariar componentes, fijar versiones y revisar alertas, fuentes y cambios del pipeline. | Inventario, alertas revisadas y decisiones registradas. | Pendiente |
| A04 Fallos criptográficos | Comprobar protección en tránsito y reposo con bibliotecas establecidas y gestión de secretos sin divulgación. | Revisión de configuraciones y pruebas de protección. | Pendiente |
| A05 Inyección | Probar entradas no confiables en consultas y salidas contextualizadas. | Pruebas de validación, consultas y presentación. | Pendiente |
| A06 Diseño inseguro | Modelar amenazas de autenticación, documentos, permisos, colas y conexiones externas; revisar cambios de diseño. | Modelo y decisiones revisadas. | Pendiente |
| A07 Fallos de autenticación | Probar TOTP, recuperación, límites de intentos, expiración de sesión y cuenta desactivada. | Resultados de pruebas y registros saneados. | Pendiente |
| A08 Fallos de integridad de software o datos | Comprobar procedencia e integridad de artefactos y preservación de versiones históricas. | Resultado de verificación de artefactos y pruebas de versionado. | Pendiente |
| A09 Fallos de registro y alerta | Comprobar registro y alerta de eventos relevantes, acceso restringido a bitácoras y ausencia de secretos. | Pruebas de eventos y configuración de alerta. | Pendiente |
| A10 Manejo incorrecto de excepciones | Simular fallos de validación, autorización, almacenamiento y bitácora y verificar denegación segura y reversión. | Pruebas de fallos y registro diagnóstico autorizado. | Pendiente |

## MITRE ATT&CK: amenazas seleccionadas

La selección refleja amenazas relevantes para una instalación de Tayka; no supone cobertura integral de ATT&CK ni describe pruebas intrusivas. La aplicabilidad y señales concretas se revisarán con el modelo de amenazas y el despliegue.

| Técnica | Escenario y comprobación defensiva prevista | Responsable propuesto / evidencia | Estado |
| --- | --- | --- | --- |
| [T1078 Cuentas válidas](https://attack.mitre.org/techniques/T1078/) | Probar revocación de una cuenta desactivada, autorización por recurso, TOTP y registros de eventos de acceso. | Desarrollo y operación / resultados de pruebas y registros saneados. | Pendiente |
| [T1190 Aplicación expuesta](https://attack.mitre.org/techniques/T1190/) | Revisar superficies expuestas y dependencias; comprobar validación de entradas, configuración y alertas con casos de prueba controlados. | Desarrollo y operación / inventario y resultados de verificación. | Pendiente |
| [T1565 Manipulación de datos](https://attack.mitre.org/techniques/T1565/) | Probar denegación de cambios no autorizados, historia de versiones y auditoría transaccional. | Desarrollo / pruebas de autorización, integridad e historia. | Pendiente |
| [T1070.004 Eliminación de archivos](https://attack.mitre.org/techniques/T1070/004/) | Comprobar acceso restringido a registros, seguimiento de fallos y disponibilidad de respaldos conforme a la configuración acordada. | Operación / revisión de accesos y prueba de recuperación. | Pendiente |

## CIS Controls v8.1: salvaguardas seleccionadas

Aplicabilidad, alcance y responsable definitivo requieren revisión por la organización operadora. Las filas identifican contribuciones concretas; ninguna por sí sola demuestra cumplimiento completo de la salvaguarda.

| Salvaguarda | Aplicación prevista en Tayka | Responsable propuesto / evidencia esperada | Estado |
| --- | --- | --- | --- |
| 16.1 Proceso seguro de desarrollo | Documentar diseño seguro, capacitación, pruebas y tratamiento de dependencias y vulnerabilidades. | Desarrollo / proceso revisado y registros. | Pendiente |
| 16.2 Recepción y tratamiento de vulnerabilidades | Definir canal de reporte, responsables, evaluación, corrección y validación. | Desarrollo y seguridad / procedimiento y seguimiento. | Pendiente |
| 16.4 Inventario de componentes externos | Mantener inventario de dependencias y componentes empleados en desarrollo. | Desarrollo / inventario versionado y revisiones. | Pendiente |
| 16.8 Separación de producción y no producción | Definir y comprobar separación de entornos y datos según la instalación elegida. | Operación / configuración y revisión documentada. | Pendiente |
| 16.12 Comprobaciones de seguridad del código | Integrar análisis estático y dinámico aplicables y revisar hallazgos durante el ciclo de vida. | Desarrollo / ejecución y seguimiento de resultados. | Pendiente |
| 16.14 Modelado de amenazas | Revisar puntos de entrada, límites de confianza y riesgos antes de implementar o modificar flujos. | Desarrollo y seguridad / modelo de amenazas y decisiones. | Pendiente |

## Referencias oficiales

- [OWASP Top 10:2025: categorías y metodología](https://top10.owasp.org/2025/0x00_2025-Introduction/).
- [MITRE ATT&CK Enterprise: técnicas](https://attack.mitre.org/techniques/); las técnicas seleccionadas tienen enlaces directos en la matriz.
- [CIS Controls v8.1](https://www.cisecurity.org/controls/v8-1) y [navegador de salvaguardas v8.1](https://www.cisecurity.org/controls/cis-controls-navigator).
- [OWASP ASVS 5.0.0](https://asvs.owasp.org/): referencia opcional para formular requisitos verificables adicionales. Su utilización o un nivel de verificación requiere decisión explícita; esta propuesta no declara conformidad ASVS.
