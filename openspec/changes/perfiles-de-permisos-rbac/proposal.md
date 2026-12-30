# Proposal

# Perfiles de permisos para Tayka GRC

**Propuesta de implementación · Pendiente de aprobación**

[Perfiles y permisos](matriz.md) · [Matriz para filtrar](matriz.csv) · [Diseño y migración](design.md) · [Plan de trabajo](tasks.md)

## Why

El **Oficial de Seguridad de la Información (OSI)** mantiene el SGSI en funcionamiento. Necesita poder revisar brechas, solicitar evidencias, actualizar riesgos y seguir acciones sin reunir perfiles por módulo. El auditor necesita consultar lo que el OSI pone a disposición para una auditoría concreta, con independencia de quienes operan el sistema.

## What Changes

### Seis perfiles iniciales

| Perfil | Trabajo que permite | Límite principal |
| --- | --- | --- |
| **P01 · OSI** | Mantener el SGSI del grupo y administrar en exclusiva los roles, permisos, perfiles y sus asignaciones. | Perfil protegido vinculado al rol existente `oficial`. Los cambios sobre su propio acceso requieren acuerdo del comité. |
| P02 · Dirección | Consultar el panel y los indicadores. | Abrir los datos fuente exige autorización propia. |
| P03 · Responsable de controles | Evaluar madurez, registrar pruebas y solicitar evidencias. | Una persona distinta revisa la prueba. |
| P04 · Gestor de riesgos | Registrar, evaluar y simular riesgos, preparar tratamientos y proponer excepciones. | Aceptar riesgos y resolver excepciones requieren facultades distintas. |
| P05 · Responsable de acciones | Documentar causa, respaldo y avance. | No cambia responsables ni plazos, ni cierra la acción. |
| **P06 · Auditor** | Consultar la auditoría asignada, sus hallazgos y los respaldos liberados. | Solo lectura, con fecha de fin obligatoria. No modifica el SGSI ni registra hallazgos. |

**P01** aparece como perfil de sistema desde la instalación y refleja las cuentas que ya tienen el rol. El OSI puede delegar tareas mediante las cuatro plantillas **P02 a P05**, combinarlas por empresa o registro compatible y crear perfiles especializados. **P06** utiliza un acceso individual de lectura. La designación externa de certificación conserva sus restricciones propias.

### Operación diaria y auditoría

El OSI mantiene inventarios, controles, políticas, documentación, riesgos, incidentes, indicadores y planes. Solicita y revisa evidencias, coordina a los responsables y comprueba vencimientos. Si un control exige una revisión independiente, otra persona autorizada debe efectuarla.

Para cada auditoría, el OSI define empresa, período y contenido visible. El auditor puede consultar el expediente autorizado y comunicar sus observaciones al OSI. El OSI registra en el SGSI los hallazgos, su origen, las acciones y el seguimiento. El auditor no crea, edita, aprueba, sube archivos, cierra ni elimina registros. La consulta queda trazada.

### Administración de accesos

- **Solo el OSI habilitado** accede a la administración en **Organización → Accesos**. Gestiona altas y bajas de roles, permisos individuales y asignaciones. Crea, duplica, edita, publica y retira perfiles personalizados. Verifica, revoca y dirige las revisiones de acceso.
- **Administración técnica** conserva el soporte de cuentas y el segundo factor según las restricciones vigentes. Se retiran la consulta administrativa de accesos y la tramitación de solicitudes para terceros. Cada titular conserva **Mis accesos**.
- **El comité** mantiene el control independiente de los cambios que afectan al propio OSI o a su rol. Vota únicamente el asunto presentado por el OSI. El sistema aplica el acuerdo exacto, sin facultar al comité para modificar permisos o asignaciones. Se excluye al beneficiario de la decisión, la verificación y el voto.
- **Arranque y recuperación** se limitan a habilitar al primer OSI o recuperar el servicio si no queda ninguno habilitado. Las suplencias funcionales no transmiten administración RBAC.

### Ejemplo de perfil personalizado

El OSI necesita que otra persona revise una evidencia durante un mes. En **Nuevo perfil** elige consultar la solicitud, abrir el respaldo y aprobar u observar la entrega. Publica la versión 1 de **Revisor de evidencias**, selecciona una cuenta operativa, limita la asignación a la solicitud concreta y confirma motivo y fechas. El auditor queda fuera de esta función.

Si después el OSI añade el permiso de prórroga, la versión 2 muestra la diferencia. La cuenta conserva la versión anterior hasta que se apruebe el reemplazo o termine su vigencia. La regla de prórrogas sigue comprobándose en cada uso.

### Criterios de implantación

- Conservar la granularidad de las 272 operaciones de la [matriz](matriz.md). El editor incluye 182 permisos configurables. Otros 61 están reservados y 29 dependen de la relación del usuario con el objeto.
- Probar primero el recorrido del OSI y del auditor sobre el mismo expediente. Verificar que la consulta funciona y que las escrituras se rechazan por cualquier canal, incluso si existe otra concesión incompatible.
- Limitar cada delegación por empresa, motivo y vigencia. Aplicar la misma política a consultas, archivos, trabajos en cola y asistentes. Comparar los accesos existentes y documentar las diferencias intencionales antes de activar cada área.

## Capabilities

### New Capabilities

- [`perfiles-de-permisos`](specs/perfiles-de-permisos/spec.md) mantiene el catálogo y las versiones de perfiles predefinidos y personalizados.
- [`asignaciones-de-acceso`](specs/asignaciones-de-acceso/spec.md) regula la gestión exclusiva del OSI, la decisión independiente y el ciclo de vida de cada asignación.
- [`autorizacion-efectiva`](specs/autorizacion-efectiva/spec.md) resuelve permisos y restricciones de negocio de forma coherente en cada canal.

### Modified Capabilities

Se precisan las reglas de [organización y accesos](../desarrollo-completo-tayka-grc/specs/organizacion-accesos/spec.md) del cambio en curso. No hay especificaciones consolidadas que sustituir en `openspec/specs`.

## Impact

Afecta a Identidad, las consultas y políticas de los módulos de negocio, el menú, el intercambio de archivos, las campañas, la bitácora y los conectores. Se conserva el monolito Laravel con Spatie, PostgreSQL, Inertia y Vue. Se añaden tablas de definición y versiones y se amplían las solicitudes existentes. La propuesta no modifica cuentas, permisos, datos ni código en ejecución.

**Criterio de entrega.** Un perfil creado desde la interfaz debe poder asignarse, probarse y retirarse sin despliegue de código. Para la misma cuenta, objeto y fecha, la interfaz, el servidor y los procesos diferidos deben coincidir tanto al permitir como al denegar.
