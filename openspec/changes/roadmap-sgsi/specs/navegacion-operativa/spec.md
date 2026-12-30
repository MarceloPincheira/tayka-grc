# Spec Delta

## Purpose

Reducir pasos para encontrar y actualizar registros sin perder el contexto o ampliar el alcance de acceso.

## ADDED Requirements

### Requirement: 1.4 Búsqueda paginada y atajo de teclado

Tayka GRC SHALL permitir enfocar la búsqueda con Ctrl+K o ⌘K y aplicar permisos, tipo y empresa antes de paginar por relevancia con desempate estable.

#### Scenario: Más de cien coincidencias
- **WHEN** una empresa autorizada tiene coincidencias posteriores a las primeras cien
- **THEN** se pueden encontrar al filtrar y recorrer todas las páginas conservando consulta y filtros, con enlaces permitidos al origen.

#### Scenario: Sin acceso
- **WHEN** un filtro apunta a una sociedad no autorizada
- **THEN** no se ofrecen sus registros, nombres, cantidades ni acciones.

#### Scenario: Edición protegida
- **WHEN** el foco está en un editor o existe un diálogo modal
- **THEN** el atajo global no interrumpe la interacción actual.

### Requirement: 1.5 Favoritos y recientes

Tayka GRC SHALL permitir fijar y quitar registros y volver a los consultados recientemente.

#### Scenario: Uso personal
- **WHEN** dos usuarios navegan desde el mismo equipo
- **THEN** cada uno solo ve sus accesos actuales sin duplicados.

#### Scenario: Pérdida de acceso
- **WHEN** un favorito o un registro reciente deja de ser visible
- **THEN** desaparece incluso su título al volver a consultar.

### Requirement: 1.6 Vistas guardadas

Tayka GRC SHALL permitir guardar por usuario y módulo filtros, columnas y orden con nombre, edición y eliminación.

#### Scenario: Recuperación
- **WHEN** se abre una vista guardada en otra sesión
- **THEN** se restablecen las opciones válidas.

#### Scenario: Opciones caducadas
- **WHEN** un campo o alcance ya no está permitido
- **THEN** se descarta la opción y se informa del ajuste. Si falta un filtro de acceso la lista queda vacía hasta seleccionar un alcance válido.

### Requirement: 1.7 Alcance global

Tayka GRC SHALL permitir elegir grupo, empresa o servicio en las vistas compatibles conservando el denominador corporativo y señalando acceso parcial.

#### Scenario: Excepción corporativa
- **WHEN** una sociedad aplicable incumple y el filtro la oculta
- **THEN** la vista distingue la selección del resultado corporativo que sigue incompleto.

#### Scenario: Permiso parcial
- **WHEN** no se puede consultar el grupo completo
- **THEN** la vista advierte del alcance limitado sin revelar datos ajenos ni afirmar cumplimiento total.

### Requirement: 1.8 Operaciones masivas

Tayka GRC SHALL anticipar el conjunto y las consecuencias de una reasignación o actualización por lote antes de confirmarla y registrar el resultado por elemento.

#### Scenario: Selección explícita
- **WHEN** se confirma la previsualización
- **THEN** se actualizan solo los elementos confirmados con resumen de resultados.

#### Scenario: Cambio concurrente
- **WHEN** un registro cambia o se revoca el permiso antes de confirmar
- **THEN** se omite el afectado, se explica el motivo autorizado y se conserva su estado.

### Requirement: 1.9 Revisión contextual

Tayka GRC SHALL ofrecer anterior y siguiente en la secuencia filtrada de fichas y devolver el foco, los filtros y el desplazamiento al cerrar.

#### Scenario: Recorrido
- **WHEN** se avanza y se retrocede en una revisión de evidencias filtrada
- **THEN** se respeta el orden visible, se indican los extremos y se restaura el foco en el registro al cerrar.

#### Scenario: Registro excluido
- **WHEN** la selección deja de pertenecer a la lista
- **THEN** se cierra o se actualiza la ficha sin abrir registros fuera del conjunto.

### Requirement: 1.10 Historial por registro

Tayka GRC SHALL presentar cambios, cargos responsables, decisiones y evidencias autorizadas en orden temporal.

#### Scenario: Reconstrucción
- **WHEN** se abre el historial de una decisión modificada
- **THEN** se distinguen autor, cargo en ese momento, fecha y efecto.

#### Scenario: Evidencia restringida
- **WHEN** un adjunto requiere un permiso independiente del que el usuario carece
- **THEN** no se muestra su contenido ni se permite recuperarlo por el historial.

#### Scenario: Evidencia autorizada
- **WHEN** se abre un adjunto desde el historial con el permiso vigente
- **THEN** se accede a la versión referenciada y se comprueba de nuevo el permiso al descargar.

### Requirement: 1.11 Formularios recuperables

Tayka GRC SHALL validar junto al campo y ofrecer autoguardado y recuperación privada de borradores en formularios extensos compatibles.

#### Scenario: Interrupción
- **WHEN** el actor regresa tras interrumpir una edición
- **THEN** puede restaurar o descartar el borrador sin sobrescribir cambios posteriores ni publicar.

#### Scenario: Exclusión de secretos
- **WHEN** se editan credenciales o campos sensibles
- **THEN** esos valores no se incorporan a borradores ni registros de actividad.

### Requirement: 1.12 Consistencia visual

Tayka GRC SHALL aplicar en los módulos las mismas convenciones de tabla, diálogo, acción contextual y estado vacío en móvil, escritorio y ambos temas.

#### Scenario: Lectura móvil
- **WHEN** se abre una tabla con textos largos a 360 píxeles
- **THEN** los estados y las acciones se leen completos y la página no se desplaza horizontalmente.

#### Scenario: Sin resultados
- **WHEN** un filtro deja la lista vacía
- **THEN** la vista ofrece limpiar el filtro y distingue esta situación de la falta de permisos.

### Requirement: 1.13 Explicaciones de acceso

Tayka GRC SHALL explicar las condiciones para actuar sobre registros visibles sin revelar recursos restringidos.

#### Scenario: Acción no disponible
- **WHEN** la persona puede consultar un registro pero carece de una atribución para modificarlo
- **THEN** se explica la condición aplicable y la operación directa se deniega.

#### Scenario: Recurso ajeno
- **WHEN** se intenta acceder a un identificador fuera del alcance
- **THEN** la respuesta no revela el título, el propietario ni la existencia del registro.
