export const maturityScale = [
    { level: 0, name: 'Incompleto', criterion: 'El control no se aplica o no alcanza su propósito.' },
    { level: 1, name: 'Ejecutado', criterion: 'Se realizan las actividades y se consigue el resultado previsto.' },
    { level: 2, name: 'Gestionado', criterion: 'Hay responsables, planificación y seguimiento de los resultados.' },
    { level: 3, name: 'Establecido', criterion: 'Se aplica un procedimiento común y documentado.' },
    { level: 4, name: 'Predecible', criterion: 'Se miden los resultados y se controlan las desviaciones frente a límites definidos.' },
    { level: 5, name: 'Innovador', criterion: 'Se prueban mejoras y se mide su efecto para perfeccionar el control.' },
] as const

export const maturityLevels = [
    { field: 'current_level', reason: 'justification', label: 'Actual', title: 'Nivel actual (As-Is)', prompt: '¿Qué demuestra la evidencia?' },
    { field: 'projected_level', reason: 'projected_reason', label: 'Proyectado', title: 'Nivel proyectado (To-Be)', prompt: '¿Qué cambiará con las mejoras previstas?' },
    { field: 'target_level', reason: 'target_reason', label: 'Objetivo', title: 'Nivel objetivo', prompt: '¿Por qué se necesita este nivel?' },
] as const
