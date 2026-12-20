# Spec Delta

## Purpose

Proporciona comprobaciones repetibles del comportamiento y del riesgo operativo sin acceder a datos reales.

## ADDED Requirements

### Requirement: Carga aislada
El sistema SHALL permitir medir volumen, latencia y efectos concurrentes en una base de pruebas aislada.

#### Scenario: Reintentos simultáneos
- **WHEN** varios procesos registran el mismo aviso para el mismo destinatario
- **THEN** se conserva un único aviso y el resultado de la prueba identifica los procesos participantes.

#### Scenario: Medición local
- **WHEN** se solicita una medición con datos sintéticos
- **THEN** se informa el volumen y la distribución de tiempos y se impide ejecutar la carga contra la base de uso normal.

### Requirement: Evidencia de seguridad
El sistema SHALL documentar el alcance local de OWASP Top 10, MITRE ATT&CK y CIS Controls con controles, pruebas y pendientes.

#### Scenario: Revisión de exposición
- **WHEN** el operador consulta la evaluación
- **THEN** puede repetir las verificaciones y distinguir fallos corregidos, riesgos remanentes y controles externos.
