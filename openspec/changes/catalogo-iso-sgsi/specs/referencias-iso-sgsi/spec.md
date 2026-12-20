# Spec Delta

## Purpose

Permite consultar la base de los requisitos del SGSI y la orientación asociada a controles por código y edición.

## ADDED Requirements

### Requirement: Catálogo verificable
El sistema SHALL incorporar las 30 cláusulas terminales de los capítulos 4 a 10 y los 93 controles del Anexo A de la edición chilena 2023 con su referencia de origen.

#### Scenario: Primera carga
- **WHEN** se validan los dos documentos autorizados y se instala el catálogo
- **THEN** quedan 30 requisitos separados de las cuatro familias de controles, con 93 referencias a 27002:2022 y sin decisiones de aplicabilidad automáticas.

#### Scenario: Repetición o conflicto
- **WHEN** el operador repite una carga idéntica o presenta un lote incompleto, alterado o incompatible
- **THEN** la repetición conserva las identidades y cualquier conflicto se rechaza sin cargas parciales ni sustitución de antecedentes.

### Requirement: Lectura de referencias
El sistema SHALL permitir a gestores explorar y buscar las ediciones y a lectores autorizados consultar el origen y la guía de sus celdas.

#### Scenario: Consulta en contexto
- **WHEN** una persona autorizada consulta un control
- **THEN** puede leer el texto, propósito, guía y páginas de las dos fuentes junto a la evaluación, sin aumentar el denominador.

#### Scenario: Acceso restringido
- **WHEN** una cuenta sin atribuciones o con permiso vencido pide el detalle de una edición
- **THEN** se deniega la lectura sin exponer su contenido.
