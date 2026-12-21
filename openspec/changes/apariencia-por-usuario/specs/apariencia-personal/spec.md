## Purpose

Aplicar la paleta aprobada del sistema de diseño en todo Tayka GRC y recordar la elección de cada persona, incluida la opción de seguir al equipo.

## ADDED Requirements

### Requirement: Preferencia individual autorizada
Tayka GRC SHALL conservar en la cuenta una de tres preferencias, Claro, Oscuro o Sistema, y ofrecerla al actor autenticado con segundo factor confirmado.

#### Scenario: Persistencia y auditoría
- **WHEN** un usuario habilitado, incluso de solo lectura, selecciona otra opción
- **THEN** se actualiza únicamente su cuenta, la bitácora registra el cambio efectivo y se recupera la opción en la próxima sesión, incluso desde otro navegador

#### Scenario: Denegaciones
- **WHEN** la petición no acredita una cuenta habilitada y verificada o incluye otra identidad o un valor inválido
- **THEN** se rechaza la operación sin modificar preferencias ni registrar un cambio exitoso

#### Scenario: Separación entre personas
- **WHEN** se cierra la sesión o se cambia de cuenta en el mismo navegador
- **THEN** la pantalla de acceso sigue al sistema y cada cuenta conserva su propia selección sin compartirla con la guía ni con otras cuentas

#### Scenario: Sesión reemplazada en otra pestaña
- **WHEN** se intenta cambiar la apariencia desde una pestaña que aún muestra la cuenta anterior
- **THEN** se rechaza el cambio sin escribir en la cuenta nueva y se indica que es necesario recargar

#### Scenario: Primer ingreso
- **WHEN** se termina la configuración inicial del segundo factor y se entra al panel
- **THEN** la preferencia y su selector están disponibles desde la primera vista sin tener que recargar

### Requirement: Apariencia automática y manual
La interfaz SHALL resolver la preferencia antes de presentar el contenido y conservarla en las visitas entre módulos y en el historial del navegador.

#### Scenario: Configuración inicial y cambio automático
- **WHEN** una cuenta nueva o previa aún no eligió una opción, o se selecciona Sistema
- **THEN** sigue la apariencia del dispositivo al abrir la vista y al cambiar en vivo, usa claro si no hay señal y mantiene guardado Sistema sin escrituras por cambios del dispositivo

#### Scenario: Elección explícita
- **WHEN** se elige Claro u Oscuro
- **THEN** se respeta la opción pese a cambios del sistema operativo, al cambiar de módulo, al volver atrás y al recargar

### Requirement: Selector accesible y reversible
La cabecera y Mi perfil SHALL ofrecer las mismas opciones de apariencia con estado visible, teclado y respuesta de guardado.

#### Scenario: Visibilidad inicial en escritorio
- **WHEN** se abre Mi perfil en una ventana de 1280 × 720, sin ediciones pendientes
- **THEN** las tres opciones de apariencia están visibles sin desplazar la página

#### Scenario: Cambio sin perder el trabajo
- **WHEN** se selecciona una opción con teclado o puntero
- **THEN** se aplica sin recargar ni perder datos de formulario, posición o filtros y se refleja el valor seleccionado en ambos accesos

#### Scenario: Error al guardar
- **WHEN** falla la persistencia
- **THEN** se comunica el problema, se conserva la última preferencia confirmada y se permite volver a intentarlo
- **AND** el aviso sigue siendo visible si se cerró el menú durante el guardado

### Requirement: Cobertura visual del producto
Tayka GRC SHALL aplicar la paleta aprobada a todos los módulos, incluyendo navegación, campos, fichas, tabla, editor, avisos, menús, modales, matrices y gráficos, con contraste mínimo de 4.5 a 1 para texto normal.

#### Scenario: Lectura y análisis
- **WHEN** se recorre la navegación en escritorio y se cambia de tema con una matriz o radar abierto
- **THEN** los componentes y gráficos actualizan sus colores sin perder información, las series conservan etiquetas y formas y los estados no dependen solo del color

#### Scenario: Acceso, segundo factor y guía
- **WHEN** se abre el acceso público o se configura el segundo factor
- **THEN** se respeta el modo del sistema y se conserva el fondo claro del QR para su lectura
- **AND** /diseno mantiene su selector de comparación independiente y sus enlaces sin alterar la cuenta
