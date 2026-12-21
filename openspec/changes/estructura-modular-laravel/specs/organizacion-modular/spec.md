## ADDED Requirements

### Requirement: Responsabilidad dentro de cada módulo
Tayka GRC SHALL agrupar las clases por responsabilidad dentro de su módulo conforme a PSR-4.

#### Scenario: Encontrar la implementación de una operación
- **WHEN** se busca una clase de un módulo de negocio
- **THEN** la ruta bajo el módulo identifica la responsabilidad y Composer resuelve su clase en esa ubicación
- **AND** los controladores usan Http/Controllers, las entradas tipadas Data, los modelos Models, las políticas Policies y las consultas Queries

### Requirement: Contratos de la aplicación
La reorganización SHALL conservar los puntos de entrada, las identidades persistidas y la lógica de autorización.

#### Scenario: Conservar acceso e historial
- **WHEN** se inicia la versión reorganizada con roles y avisos de una instalación previa
- **THEN** los roles mantienen su asociación y un aviso pendiente puede ejecutarse con su nombre serializado original
- **AND** un reintento respeta la visibilidad y la entrega única

#### Scenario: Operar por HTTP y consola
- **WHEN** se cargan las rutas, middleware y comandos
- **THEN** se conservan sus nombres públicos, métodos, permisos y destinos lógicos
- **AND** los enlaces documentales conducen a la ubicación nueva de cada clase

### Requirement: Páginas y pruebas por módulo
La interfaz SHALL separar las páginas públicas de Inertia de sus componentes auxiliares dentro del módulo. Las pruebas de aceptación se agruparán por capacidad cuando tengan un ámbito propio.

#### Scenario: Abrir una página conocida
- **WHEN** Laravel solicita una página mediante su nombre lógico
- **THEN** la página sigue en la raíz de su módulo y los componentes auxiliares están en subcarpetas
- **AND** el navegador puede cargar las dependencias de controles, riesgos, perfil y panel sin que los componentes internos se registren como páginas independientes

#### Scenario: Localizar pruebas y documentación
- **WHEN** se consulta la guía de una capacidad
- **THEN** se conservan los enlaces a las pruebas, vistas y clases citadas tras su traslado
