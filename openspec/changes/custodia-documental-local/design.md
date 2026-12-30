# Design

## Context

La conciliación diaria detecta problemas y puede cambiar el estado de una versión. Las emisiones se conservan cifradas en PostgreSQL y los originales en el disco privado.

## Goals / Non-Goals

Permitir comparar una restauración con un corte custodiado por separado. La identidad de quien lo firma, el sello de tiempo y la aceptación del contenido se resuelven fuera de la aplicación.

## Decisions

- Comprobar la totalidad de versiones y emisiones mediante una orden Artisan reservada a operadores. Evitar una ruta de descarga o un nuevo permiso de usuario.
- Emplear una instantánea de PostgreSQL en lectura y el verificador de archivos sin efectos secundarios. Suspender escritores durante el corte para coordinar los objetos con la base.
- Usar una representación estable, sin fecha de ejecución ni datos libres, y la entrada estándar para cotejarla desde el equipo del custodio. Mantener claves y firmas independientes de la base.

## Risks / Trade-offs

Quien controla el origen puede alterar la aplicación antes del corte. El operador debe cotejar los originales confiables, firmar en otro entorno y ensayar la restauración. El alcance se limita a versiones y emisiones. Se requiere además respaldar la base de datos completa, los objetos privados y las claves.
