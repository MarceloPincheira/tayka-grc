export type Connection = {
    id: number
    client: string
    categories: string[]
    created_at: string
    last_used_at: string | null
}

type Category = { label: string, fields: string }

const categories: Record<string, Category> = {
    controls: {
        label: 'Controles',
        fields: 'Identificadores del control y del alcance, código, nombre, marco, edición, aplicabilidad, implementación y verificación.',
    },
    maturity: {
        label: 'Madurez',
        fields: 'Identificadores del control y del alcance, código, nombre, niveles actual, proyectado y objetivo, y brecha.',
    },
    risks: {
        label: 'Riesgos',
        fields: 'Nombre, método, puntuación, escala y fecha de las evaluaciones inherente y residual, y verificación pendiente.',
    },
    documents: {
        label: 'Documentos vigentes',
        fields: 'Identificador del documento, título, tipo, versión y vigencia.',
    },
    evidence: {
        label: 'Evidencias',
        fields: 'Título de la solicitud, estado, período y plazo de entrega.',
    },
}

export function describeAccess(keys: string[]): Category[] | null {
    if (!keys.length || keys.some(key => !Object.hasOwn(categories, key))) return null
    return keys.map(key => categories[key])
}
