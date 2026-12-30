# Spec Delta

## Purpose

Permitir que las personas acrediten la finalización de una campaña y que los responsables cotejen el logro con el registro interno.

## ADDED Requirements

### Requirement: Certificado individual de finalización

Tayka GRC SHALL permitir descargar el certificado de una asignación aprobada en PDF de una página, conservar la descarga HTML previa y comprobar los requisitos y el acceso en cada descarga.

#### Scenario: Aprobación verificable

- **WHEN** el titular o un responsable con permiso de consulta descarga el certificado de una asignación que cumplió los requisitos
- **THEN** obtiene un archivo privado con la persona, la empresa, la campaña y la fecha del logro, sin material, respuestas ni evidencias
- **AND** el PDF muestra una referencia interna que permite localizar la campaña y la asignación
- **AND** la emisión deja constancia de quién descargó el certificado, su formato y a qué asignación corresponde

#### Scenario: Pendiente o datos inconsistentes

- **WHEN** falta la aprobación registrada, la asistencia acreditada exigida o un intento aprobado con la puntuación requerida en la misma campaña
- **THEN** se deniega la descarga en ambos formatos incluso si el solicitante puede gestionar la campaña

#### Scenario: Logros históricos

- **WHEN** se actualiza el material de una campaña después de aprobar
- **THEN** sigue disponible el certificado con la fecha del logro original

#### Scenario: Acceso fuera de alcance

- **WHEN** alguien sin permiso intenta obtener un certificado ajeno, usa una asignación de otra campaña o ha perdido su acceso
- **THEN** se rechaza la descarga sin exponer el certificado ni registrar una emisión

### Requirement: Validación interna de certificados

Tayka GRC SHALL distinguir la huella de los datos certificados de la huella de cada archivo final y permitir su comprobación con los permisos actuales de la inscripción.

#### Scenario: Constancia impresa
- **WHEN** se descarga un certificado aprobado
- **THEN** el PDF de una página y el HTML muestran la misma referencia y los 64 caracteres de la huella SHA-256 de los datos del logro. Cambiar un dato certificado cambia esa huella. La emisión registra además el SHA-256 de los bytes descargados

#### Scenario: Comprobar una copia
- **WHEN** el titular o responsable abre «Validar certificado» y selecciona un PDF
- **THEN** ve la huella de los datos actuales y la del archivo elegido. El navegador calcula el SHA-256 localmente y envía solo la huella para cotejarla con las emisiones de PDF de esa inscripción
- **AND** identifica coincidencias incluso con descargas previas. Una modificación, un archivo de otra inscripción o una descarga anterior al registro de huellas no se presenta como verificada

#### Scenario: Validación sin acceso o incompleta
- **WHEN** el solicitante carece de acceso, la aprobación no acredita los requisitos, la huella tiene formato inválido o la consulta falla
- **THEN** no se confirma la validez, no se expone información de terceros ni se conserva un resultado positivo anterior. Consultar una huella no crea una emisión
