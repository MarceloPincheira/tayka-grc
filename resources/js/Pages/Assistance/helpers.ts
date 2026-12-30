export function validFragment(source: string, value: string) {
    return !!value.trim() && value === value.trim() && value.length <= 4000 && source.includes(value)
}

export type ContentPermission = { connected: boolean; content: boolean; restricted_content: boolean }
const restrictedSources = new Set<keyof typeof sourceNames>(['source', 'training', 'decision', 'corte', 'answer'])

export function canReceive(connection: ContentPermission, type?: keyof typeof sourceNames) {
    return connection.connected && connection.content &&
        (!type || !restrictedSources.has(type) || connection.restricted_content === true)
}

export function fragmentUrl(type: string, id: number) {
    if ((type === 'source' || type === 'training') && validSourceId(id)) {
        return '/asistencia-local?type=' + type + '&id=' + id + '#compartir'
    }
    return '/asistencia-local'
}

export function sourceFromLink(url: string) {
    const query = new URL(url, 'https://tayka.local').searchParams
    if (query.has('code') || query.has('connection')) return
    if (query.getAll('type').length !== 1 || query.get('type') !== 'source') return
    const ids = query.getAll('id')
    const id = Number(ids[0])
    if (ids.length === 1 && validSourceId(id) && String(id) === ids[0]) return id
}

export function validSourceId(value: number | string) {
    return typeof value === 'number' && Number.isSafeInteger(value) && value > 0
}

export const sourceNames = {
    source: 'Archivo de incorporación',
    revision: 'Versión en revisión',
    decision: 'Decisión de control',
    document: 'Documento vigente',
    corte: 'Corte de auditoría',
    answer: 'Respuesta aprobada',
    training: 'Material de capacitación',
    evidence: 'Versión de evidencia',
}

export const fragmentFields = {
    source: {
        label: 'ID del archivo',
        help: 'En «Incorporar SGSI», abre el archivo con «Consultar fuente» para revisar el envío sin copiar el ID. También puedes escribir aquí el número del archivo que aparece después de # en «Incorporar SGSI».',
    },
    revision: {
        label: 'ID de la versión en revisión',
        help: 'En «Revisión documental», copia el enlace de «Fuente inicial». Usa el número que sigue a /versiones/.',
    },
    decision: {
        label: 'ID de la decisión',
        help: 'En «Controles», copia el enlace «Solicitar evidencia». Usa el número que sigue a decision_id=.',
    },
    document: {
        label: 'ID de la versión vigente',
        help: 'Copia el enlace de descarga de la versión vigente en la biblioteca. Usa el número que sigue a /versiones/.',
    },
    corte: {
        label: 'ID del corte',
        help: 'En «Auditoría y dirección», abre «Elegir corte» y usa el número que aparece tras # junto a la fecha.',
    },
    training: {
        label: 'ID de la campaña',
        help: 'En Organización → Capacitación, abre la campaña y copia el número que aparece junto a su nombre. Revisa el texto del material y de la presentación PDF antes de compartirlo.',
    },
    answer: {
        label: 'ID de la respuesta',
        help: 'En el enlace directo a la pregunta del cuestionario revisado, usa el número que sigue a #pregunta-.',
    },
    evidence: {
        label: 'ID de la versión de evidencia',
        help: 'En «Evidencias», copia el enlace de descarga de la versión aprobada. Usa el número que sigue a /versiones/.',
    },
} satisfies Record<keyof typeof sourceNames, { label: string; help: string }>

export function parseColumns(input: string): Record<string, string> | null {
    const result: Record<string, string> = {}
    for (const pair of input.split(',')) {
        const match = /^([A-Z]{1,3})\s*=\s*([a-z_]+)$/.exec(pair.trim())
        if (!match || result[match[1]] || Object.values(result).includes(match[2])) return null
        result[match[1]] = match[2]
    }
    return result
}

export const client = { code: 'Claude Code', desktop: 'Claude Desktop', chatgpt: 'ChatGPT Desktop', codex: 'Codex CLI' }
export type Client = keyof typeof client
export type LocalConnection = {
    id: number
    client: Client
    destination: string
    expires_at: string
    connected: boolean
}
export type ChatGptWeb =
    | { status: 'available'; url: string }
    | { status: 'disabled' | 'private' | 'unregistered' | 'ineligible'; url: null }

const scripts = { code: 'install.mjs', chatgpt: 'chatgpt.mjs', codex: 'codex.mjs' }

export function setupCommand(id: Client, address: string): string | null {
    // El texto se copia a una terminal. Aceptar solo el origen y un alfabeto seguro.
    if (id === 'desktop' || !/^https?:\/\/(?:[a-z0-9.-]+|\[[a-f0-9:]+\])(?::\d+)?\/?$/i.test(address)) return null
    try {
        const { origin, hostname, protocol } = new URL(address)
        if (protocol === 'http:' && !['localhost', '127.0.0.1', '[::1]'].includes(hostname)) return null
        const target = hostname.startsWith('[') ? '"' + origin + '"' : origin
        return 'node ' + scripts[id] + ' ' + target
    } catch {
        return null
    }
}
