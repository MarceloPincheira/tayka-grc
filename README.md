# Tayka GRC

Aplicación de gobierno, riesgo y cumplimiento para una organización con una o varias empresas. El entorno local permite trabajar con identidad y segundo factor, organización, inventarios, cumplimiento, evidencias, riesgos, auditorías, comité, terceros, Excel, comunicaciones y panel ejecutivo. La [trazabilidad](openspec/changes/desarrollo-completo-tayka-grc/trazabilidad.md) vincula cada función con su prueba. La instalación de producción sigue pendiente de las decisiones de [operación](docs/operacion.md). El proyecto conserva las 28 funciones del [alcance funcional](GRC-alcance-funcional.md) y la [arquitectura acordada](Tayka-GRC-arquitectura.md).

Consulta la [guía de la biblioteca documental](docs/gestion-documental.md) para consolidar originales, redactar sin escribir Markdown, revisar versiones y distribuir políticas o anexos al grupo.

La [guía del conector MCP](docs/conector-mcp.md) explica cómo habilitar consultas de solo lectura desde ChatGPT y Claude, delimitar el acceso y revocarlo desde el perfil. La integración es opcional y viene desactivada.

## Primer arranque local

Necesitas Git, Docker con Compose, una terminal POSIX y OpenSSL. Desde la raíz del repositorio, ejecuta en orden los siguientes comandos.

```sh
sh bin/init-env
git config --local core.hooksPath .githooks
docker compose build web postgres queue node
docker compose run --rm --no-deps web composer install
docker compose run --rm node npm ci
docker compose run --rm node npm run build
docker compose run --rm web php artisan migrate
docker compose up -d --wait web horizon scheduler
```

`bin/init-env` crea `.env` con una clave de aplicación y una contraseña de PostgreSQL si el archivo todavía no existe. Conserva el archivo en local. El hook [pre-commit](.githooks/pre-commit) ejecuta Larastan en el contenedor `web` sobre los archivos preparados para cada commit.

### Grupo, sociedades y cargos

En [Controles → Alcance del grupo](http://localhost:8080/controles?tab=grupo) se mantiene la declaración de alcance y el historial de la certificación del grupo. Consulta la [guía para incorporar una sociedad](docs/alcance-grupo.md) y la [guía de relevos y vacantes](docs/continuidad-cargos.md).

### Catálogo ISO del SGSI

En [Controles → Catálogo ISO](http://localhost:8080/controles?catalog=iso), el oficial puede consultar los requisitos del SGSI y el Anexo A con orientación de 27002. La [guía de consulta e instalación](docs/catalogo-iso.md) explica cómo cargar los dos PDF autorizados en otra instalación. El repositorio solo incluye el importador y ejemplos ficticios.

### Primer acceso al GRC

En una instalación vacía, ejecuta una sola vez el siguiente comando con el correo de quien realiza el arranque. La contraseña se introduce de forma oculta y admite de 14 a 72 bytes.

```sh
docker compose exec web php artisan tayka:bootstrap tu-correo@tu-organizacion.cl
```

1. Abre [Iniciar sesión](http://localhost:8080/login). Vincula un autenticador TOTP, confirma el código antes de que expire la inscripción y guarda los códigos de recuperación en un lugar seguro. Cada código sirve una vez.
2. En **Organización**, registra la ficha del primer oficial y habilita su cuenta con un correo propio, distinto del correo de arranque.
3. En **Accesos**, solicita asignar el rol de oficial de seguridad a esa cuenta. Aprueba y confirma la decisión. Esta excepción inicial permite comenzar antes de constituir el comité.
4. En **Organización**, finaliza el arranque. La cuenta inicial se desactiva. El oficial inicia sesión, elige una contraseña personal diferente de la temporal y confirma su propio segundo factor.
5. Registra las empresas y administra los tres catálogos de áreas, cargos y funciones. Asigna cada responsabilidad a una empresa con vigencia explícita. Las asignaciones heredadas sin empresa requieren revisión. El sistema conserva la historia sin deducir una filial.

Consulta la [guía de riesgos, comité y terceros](docs/riesgos-y-diligencia.md) y la [guía de intercambio Excel](docs/intercambio.md). El [sistema de diseño](docs/sistema-diseno.md) se puede consultar en la [guía interactiva](http://localhost:8080/diseno). La ruta está habilitada en desarrollo local y pruebas, y queda fuera de producción. Para ver cambios de Vue o CSS, repite `docker compose run --rm node npm run build` y recarga la página.

### Recorrer el sistema con datos ficticios

En [Organización → Áreas y cargos](http://localhost:8080/organizacion?tab=catalogos&catalog=functions) el oficial puede buscar y editar áreas, cargos y funciones con su descripción. En Asignaciones también puede crear una función al asignar un titular.

Tras el primer acceso, la carga opcional de [ejemplos de revisión](docs/datos-revision.md) requiere un único oficial activo y almacenamiento privado local. Agrega registros al entorno actual, incluidos los indicadores y, si el historial está vacío, la primera declaración de alcance ficticia del grupo.

```sh
docker compose exec web php artisan db:seed --class=ReviewSeeder --no-interaction
```

## Auditoría integral

La [segunda propuesta de OpenSpec](openspec/changes/auditoria-integral-tayka-grc/proposal.md) complementa la construcción inicial. Consulta el [índice de las 28 funciones](docs/auditoria/README.md), los [recorridos por perfil](docs/auditoria/experiencia.md), los [controles y hallazgos de seguridad](docs/auditoria/seguridad.md) y el [ensayo de concurrencia](docs/auditoria/carga.md). Para repetir este último ejecuta `sh bin/verify-load` con las imágenes ya construidas.

Al actualizar una instalación previa, reconstruye también la imagen node y ejecuta npm ci en su contenedor. Las migraciones agregan tipos de inventario, vínculos y evidencias de contrato y el autorizador de las series de evidencias. Revisa los permisos por registro anteriores sin tipo y las programaciones antiguas en pausa antes de reanudar la operación.

## Comprobaciones locales

Con los servicios activos y la interfaz compilada, ejecuta Pint, Pest, la comprobación de tipos, Vitest y Playwright. Las pruebas PHP usan la base separada `tayka_test`. Playwright comparte la red aislada de `test-web` con PostgreSQL de pruebas en memoria y sin salida a Internet y prueba la interfaz en escritorio y móvil.

```sh
docker compose exec web vendor/bin/pint --test
docker compose exec web composer test
docker compose run --rm node npm run check
docker compose run --rm node npm test
docker compose up -d --wait --force-recreate test-web
docker compose run --rm browser npm run e2e -- --workers=3
sh bin/verify-recovery
```

Consulta el alcance y los pendientes de OWASP Top 10, MITRE ATT&CK y CIS Controls en la [matriz de validación de seguridad](openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md).

## Integración continua

Ejecuta `sh bin/review-ux` para regenerar las capturas y comprobar accesibilidad y ancho de las vistas con ejemplos en una instalación de prueba desechable. Consulta [cómo revisar los resultados](docs/auditoria/experiencia.md#repetir-la-revisión).

Para recorrer altas, decisiones y cierres con datos aislados, ejecuta `sh bin/review-ux --flujos`. La [guía por módulo](docs/auditoria/flujos-escritorio.md) describe las pruebas de escritorio y cómo abrir la galería de pasos.

Tras el arranque, `sh bin/verify` usa el mismo hook Larastan que Git y ejecuta Pint, Pest, TypeScript, Vitest, Vite, Playwright y la prueba de recuperación aislada. Preparar los cambios con Git antes de probar el hook. En GitHub Actions, [.github/workflows/calidad.yml](.github/workflows/calidad.yml) añade el análisis del historial con Gitleaks y la revisión de dependencias. Dependabot revisa Composer, npm, Docker y GitHub Actions cada semana. Se puede verificar localmente con estos comandos.

```sh
docker run --rm --network none -v "$PWD:/src:ro" zricethezav/gitleaks:v8.24.3 git --redact --no-banner --gitleaks-ignore-path /src/.gitleaksignore /src
docker compose run --rm --no-deps -T web composer audit --locked
docker compose run --rm -T node npm audit --audit-level=high
```
