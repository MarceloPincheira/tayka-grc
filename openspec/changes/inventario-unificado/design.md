## Decisiones

Se reutiliza la consulta de asignaciones vigentes, la autorización de la nómina y la proyección mínima de sus datos. El inventario presenta una fila de tipo Persona por persona y empresa. El enlace abre su ficha en Organización. La composición de filas es de presentación. Las personas no se copian al catálogo de activos ni entran en sus acciones de edición y selección por lotes.

Una ficha recién creada aparece en la lista cuando tiene un cargo vigente que identifica la empresa. Los registros existentes conservan su código y sus acciones. La URL anterior redirige manteniendo los parámetros restantes. El inventario omite las personas para quienes carezcan de acceso a la nómina.

## Verificación de acceso

El servidor conserva el control de acceso por rol y empresa. Se verifica que una concesión de lectura o de gestión del inventario no exponga datos de la nómina. La bitácora identifica que la consulta incluyó la nómina sin guardar nombres ni datos de contacto.

## Custodia de procesos y RACI

El inventario conserva los cargos de propietario y custodio por proceso. La migración permite un custodio pendiente en registros existentes e integraciones que todavía no entregan ese dato. La UI solicita ambos cargos al crear un proceso. La reasignación de custodia usa los mismos permisos, control de concurrencia y bitácora que la de propiedad.

Al registrar una actividad RACI de un proceso, el editor sugiere el custodio como R y el propietario como A. Los cargos se pueden ajustar para la actividad y C e I se eligen al crearla. Los cambios posteriores en el inventario no modifican las actividades ya guardadas.
