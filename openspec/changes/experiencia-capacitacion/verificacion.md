# Verificación de la experiencia de capacitación

## Desarrollo guiado por pruebas

- En Pest se reprodujeron los fallos de filtros, ámbito personal, totales y retorno después de una acción. Se consultan los registros permitidos antes de filtrar y paginar. Las pruebas de las descargas diferenciadas fallaron primero por falta del formato y por el nombre genérico.
- En Vitest se probaron la navegación, el progreso y los requisitos, la convocatoria, los errores de alta, la preparación de preguntas y el filtrado de participantes. Las pruebas nuevas fallaron antes de implementar los auxiliares correspondientes.
- El recorrido de publicación falló inicialmente al faltar el paso **Continuar**. En verde se comprobó la conservación de archivos y respuestas, el cambio de perfil, el reintento, la descarga y el retorno al listado. La prueba específica de descarga desde seguimiento detectó que la referencia no formaba parte del enlace al PDF.

## Comprobaciones adicionales

La revisión incluyó las vistas de escritorio y móvil, análisis de accesibilidad automatizado y comprobaciones de desbordamiento. La carga puntual autorizada de ejemplo se probó primero en una base aislada. Se verificaron dos inscripciones, una aprobada y otra pendiente, y el acceso al PDF exclusivo para la inscripción aprobada. La carga queda fuera de migraciones, datos iniciales y automatizaciones.

## Controles y límites

- OWASP A01, MITRE ATT&CK T1078 y CIS 6. Se comprueban empresa, asignación vigente, acceso propio y pérdida de acceso. Las vistas de gestión y participación comparten la política del servidor.
- OWASP A08, MITRE ATT&CK T1565.001 y CIS 3 y 8. La nómina se recalcula al publicar. Las descargas se autorizan en cada solicitud y mantienen la verificación de integridad de los archivos y el registro de emisión.
- Queda pendiente la evaluación manual con lectores de pantalla y personas que usan por primera vez la instalación. Las pruebas automatizadas no cubren todos los dispositivos.
