## ADDED Requirements

### Requirement: Ficha comercial de clientes

El inventario SHALL permitir a usuarios con gestión corporativa registrar y editar una ficha de cliente con nombre, razón social, identificación fiscal, país, persona de contacto, correo y teléfono.

#### Scenario: Alta y edición
- **WHEN** el gestor crea o edita un cliente
- **THEN** la interfaz agrupa la identificación y el contacto, exige el nombre y acepta el resto de los datos como opcionales
- **AND** los datos válidos se conservan al recargar y se pueden borrar sin cambiar el identificador del cliente
- **AND** se registra el cambio con los nombres de los campos, excluidos sus valores

#### Scenario: Ficha anterior
- **WHEN** el gestor consulta un cliente que solo tiene nombre
- **THEN** puede completar los datos y consultar sus integraciones visibles desde la ficha
- **AND** el buscador del listado acepta nombre, razón social e identificación fiscal autorizada

#### Scenario: Consultas de lectura
- **WHEN** un usuario carece de gestión corporativa
- **THEN** el servidor devuelve la referencia visible al cliente sin sus nuevos datos y protege las mutaciones
