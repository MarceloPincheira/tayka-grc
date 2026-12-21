set shell := ["sh", "-cu"]

# Mostrar las tareas disponibles.
default:
    @just --list

# Preparar la configuración local y las dependencias.
setup:
    sh bin/init-env
    git config --local core.hooksPath .githooks
    docker compose build web postgres queue node
    docker compose run --rm --no-deps web composer install
    docker compose run --rm node npm ci
    docker compose run --rm node npm run build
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
    docker compose run --rm node npm run build

# Ejecutar la suite de PHP con base aislada.
test:
    docker compose exec -T web composer test

# Verificar el formato PHP.
format-check:
    docker compose exec -T web vendor/bin/pint --test

# Ejecutar comprobación de tipos y pruebas de interfaz.
frontend-test:
    docker compose run --rm -T node npm run check
    docker compose run --rm -T node npm test

# Ejecutar los recorridos de navegador con base aislada.
browser-test:
    docker compose up -d --wait --force-recreate test-web
    docker compose run --rm -T browser npm run e2e -- --workers=3

# Ejecutar todas las comprobaciones locales.
verify:
    sh bin/verify

# Ejecutar comandos Artisan adicionales.
artisan *args:
    docker compose exec web php artisan {{args}}

# Crear una cuenta de oficial con contraseña introducida de forma oculta.
oficial email:
    docker compose exec web php artisan tayka:crear-oficial {{email}}
