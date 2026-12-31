# Proposal

## Why

El escaneo del historial detuvo la integración antes de las pruebas por valores sintéticos o públicos. La verificación habitual también deja recorridos que necesitan una instalación independiente fuera del pipeline.

## What Changes

- Verificar los hallazgos y reconocer únicamente sus huellas históricas exactas.
- Incluir los escenarios de grupo, las vistas con datos de ejemplo y la carga en la validación de cada entrega.
- Mantener los controles de calidad, recuperación, dependencias e imágenes. Verificar dev y después su integración en main sin integrar la rama de funcionalidad.

## Capabilities

### New Capabilities

- `validar-pipeline-completo` — Cobertura reproducible en integración continua con datos aislados.

### Modified Capabilities

Ninguna.

## Impact

GitHub Actions y herramientas de validación en contenedores. El alcance excluye las bases de negocio y las entregas de funcionalidad independientes.

En la revisión de UX se corrigen también los nombres accesibles de las celdas de la matriz del panel que incumplen la coincidencia con el texto visible. Se mantienen los datos, la escala y las decisiones de riesgo.
