# Nómina de personas en Activos

## Registrar una persona

1. En [Organización → Personas y cuentas](manual/02-organizacion.md#crear-una-ficha-y-habilitar-la-cuenta), busca su nombre. Si ya tiene ficha, ábrela para evitar duplicados. Si es nueva, pulsa **Crear ficha**. La empresa contratante es opcional.
2. En la ficha, pulsa **Asignar cargo**. Elige la empresa donde desempeña ese cargo, el área, el cargo y la función. La empresa donde ejerce el cargo puede ser distinta de la contratante.
3. Comprueba el inicio y el fin de la asignación. Si dejas ambos vacíos, empieza ahora y permanece vigente hasta que la cierres. Guarda la asignación.
4. Pulsa **Ver personas en Activos**. También puedes abrir **Inventario → Activos → Personas** y buscar por nombre o cargo o filtrar por empresa.

El directorio admite personas sin cuenta y sin cargo. En Activos, la nómina cuenta a cada persona una sola vez y muestra una fila por cada empresa donde tiene cargos vigentes. La cuenta y sus permisos se gestionan por separado. Las convocatorias de capacitación consideran la empresa donde se ejerce el cargo y los filtros de la campaña. Para incorporar altas posteriores, actualiza los participantes en la campaña.

## Mantener los datos

Pulsa el nombre en Activos para volver a la ficha. Corrige allí los datos personales. Para finalizar un cargo, usa **Ver o cerrar asignaciones**. Para incorporar otro cargo, pulsa **Asignar cargo**. Si solo cambia la empresa contratante, actualiza el vínculo laboral y comprueba si corresponde modificar también las asignaciones.

La baja personal excluye a la persona de los activos vigentes en todas las empresas. El historial se conserva en Organización. Vuelve a abrir la vista si alguien modificó la nómina en otra sesión.

## Alcance y comprobaciones

El inventario de personas es de consulta para el oficial de seguridad. Las asignaciones vigentes alimentan la vista de personas cada vez que se abre. El inventario de información y sistemas conserva sus propios registros, dependencias y acciones de edición. Quedan pendientes de decisión los permisos delegados para consultar nombres desde Activos y la posible valoración de riesgos por persona.

| Referencia de la [matriz del proyecto](../openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md) | Comprobación local | Pendiente operativo |
| --- | --- | --- |
| OWASP A01, MITRE ATT&CK T1078 y CIS Controls 6 | [Pruebas de acceso](../tests/Feature/Workspace/InventoryPeopleTest.php) con permisos de inventario por empresa y por registro. La vista de personas requiere el rol de oficial activo. La vista general omite las fichas. | Revisar quién tiene el rol en cada instalación. |
| OWASP A09 y CIS Controls 8 | La consulta registra el actor y el destino `personas` en `inventory.view`. La prueba verifica que el evento omite nombres y contactos. | Revisar la conservación y el acceso a la bitácora en el entorno de operación. |

Las pruebas de [inventario](../tests/Feature/Workspace/InventoryPeopleTest.php), [filtros](../tests/frontend/inventory-people.test.ts) y [recorrido de alta](../tests/browser/inventory-people.spec.ts) fallaron antes de implementar los cambios y pasaron después. La denegación por permiso sobre un único activo se añadió como regresión posterior. El recorrido de alta se comprobó también en móvil.
