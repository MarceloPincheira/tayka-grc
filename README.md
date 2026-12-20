# Tayka GRC

Aplicación de gobierno, riesgo y cumplimiento para una organización con una o varias empresas. **En desarrollo.** La base técnica y el [sistema de diseño](docs/sistema-diseno.md) están en revisión. Los módulos de negocio siguen pendientes. El proyecto conserva las 28 funciones del [alcance funcional](GRC-alcance-funcional.md) y la [arquitectura acordada](Tayka-GRC-arquitectura.md).

## Primer arranque local

Necesitas Git, Docker con Compose, una terminal POSIX y OpenSSL. Desde la raíz del repositorio, ejecuta en orden los siguientes comandos.

```sh
sh bin/init-env
git config --local core.hooksPath .githooks
docker compose build web
docker compose run --rm --no-deps web composer install
docker compose run --rm node npm ci
docker compose run --rm node npm run build
docker compose run --rm web php artisan migrate
docker compose up -d
```

`bin/init-env` crea `.env` con una clave de aplicación y una contraseña de PostgreSQL si el archivo todavía no existe. Conserva el archivo en local. El hook [pre-commit](.githooks/pre-commit) ejecuta Larastan en el contenedor `web` sobre los archivos preparados para cada commit.

Abre la [guía interactiva](http://localhost:8080/diseno). Usa datos ficticios. La ruta está habilitada en desarrollo local y pruebas, y queda fuera de producción. Para ver cambios de Vue o CSS, repite `docker compose run --rm node npm run build` y recarga la página.

## Comprobaciones locales

Con los servicios activos y la interfaz compilada, ejecuta Pint, Pest, la comprobación de tipos, Vitest y Playwright. Las pruebas PHP usan la base separada `tayka_test`. Playwright comparte la red aislada de `test-web` con PostgreSQL de pruebas en memoria y sin salida a Internet y prueba la interfaz en escritorio y móvil.

```sh
docker compose exec web vendor/bin/pint --test
docker compose exec web composer test
docker compose run --rm node npm run check
docker compose run --rm node npm test
docker compose run --rm browser npm run e2e
```

Consulta el alcance y los pendientes de OWASP Top 10, MITRE ATT&CK y CIS Controls en la [matriz de validación de seguridad](openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md).

## Integración continua

Tras el arranque, `sh bin/verify` usa el mismo hook Larastan que Git y ejecuta Pint, Pest, TypeScript, Vitest, Vite y Playwright. Preparar los cambios con Git antes de probar el hook. En GitHub Actions, [.github/workflows/calidad.yml](.github/workflows/calidad.yml) añade el análisis del historial con Gitleaks y la revisión de dependencias. Dependabot revisa Composer, npm, Docker y GitHub Actions cada semana. Se puede verificar localmente con estos comandos.

```sh
docker run --rm --network none -v "$PWD:/src:ro" zricethezav/gitleaks:v8.24.3 git --redact --no-banner /src
docker compose run --rm --no-deps -T web composer audit --locked
docker compose run --rm -T node npm audit --audit-level=high
```
