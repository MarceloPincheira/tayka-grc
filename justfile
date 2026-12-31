set shell := ["sh", "-cu"]

# Mostrar las tareas disponibles.
default:
    @just --list

# Preparar la configuración local y las dependencias.
setup:
    sh bin/init-env
    git config --local core.hooksPath .githooks
    docker compose --profile tools build web postgres queue node browser
    docker compose run --rm --no-deps web composer install
    docker compose run --rm node sh bin/install-frontend
    docker compose run --rm node node --run build
    docker compose run --rm web php artisan migrate
    docker compose up -d --wait web horizon scheduler

# Iniciar los servicios del entorno.
up:
    docker compose up -d --wait web horizon scheduler

# Detener los servicios conservando los datos.
down:
    docker compose stop

# Ver el estado de los servicios.
status:
    docker compose ps

# Seguir los registros de los servicios.
logs *services:
    docker compose logs --follow {{services}}

# Aplicar las migraciones pendientes.
migrate:
    docker compose exec web php artisan migrate

# Cargar datos de ejemplo explícitamente.
examples:
    docker compose exec web php artisan db:seed --class=ReviewSeeder --no-interaction

# Compilar los recursos de interfaz.
build:
    docker compose run --rm node node --run build

# Actualizar las herramientas sin iniciar ni migrar la aplicación.
tools:
    docker compose --profile tools build --pull node browser
    docker compose run --rm -T node sh bin/install-frontend

# Comprobar avisos altos y críticos en las imágenes locales.
scan-images:
    sh bin/scan-images

# Ejecutar el análisis estático con el nivel compartido por el hook y la CI.
analyse:
    docker compose run --rm --no-deps -T web vendor/bin/phpstan analyse -c phpstan.neon.dist --memory-limit=1G

# Ejecutar la suite de PHP con base aislada.
test:
    docker compose exec -T web composer test

# Verificar el formato PHP.
format-check:
    docker compose exec -T web vendor/bin/pint --test

# Ejecutar comprobación de tipos y pruebas de interfaz.
frontend-test:
    docker compose run --rm -T node node --run check
    docker compose run --rm -T node node --run test
    docker compose run --rm -T node node --test tests/connector/local.test.mjs

# Ejecutar los recorridos de navegador con base aislada.
browser-test:
    docker compose up -d --wait --force-recreate test-web
    docker compose run --rm -T browser node --run e2e -- --workers=3

# Verificar el grupo opcional en serie porque cada escenario cambia el directorio de prueba.
browser-groups:
    docker compose up -d --wait --force-recreate test-web
    docker compose run --rm -T -e SGSI_GROUP_TEST=1 browser node --run e2e -- --workers=1 tests/browser/alcance-modulos.spec.ts tests/browser/identidad-empresas.spec.ts tests/browser/sgsi-comun.spec.ts tests/browser/biblioteca-grupo.spec.ts tests/browser/group-declarations.spec.ts tests/browser/servicios-proveedores.spec.ts tests/browser/alcance-legal.spec.ts

# Ejecutar todas las comprobaciones locales.
verify:
    sh bin/verify

# Ejecutar comandos Artisan adicionales.
artisan *args:
    docker compose exec web php artisan {{args}}

# Crear una cuenta de oficial con contraseña introducida de forma oculta.
oficial email:
    docker compose exec web php artisan tayka:crear-oficial {{email}}
