import type { JSONContent } from '@tiptap/core'
import type { documentKinds } from '../types'
import type { PageSections, SectionStyle } from './pageSections'

export type DocumentKind = keyof typeof documentKinds
export const paperFonts = ['Arial', 'Times New Roman', 'Courier New'] as const
export type Layout = {
    paper: 'A4' | 'Letter'
    orientation: 'portrait' | 'landscape'
    margins: Record<'top' | 'bottom' | 'left' | 'right', number>
    fontFamily: typeof paperFonts[number]
    fontSize: number
    color: string
    header: string
    footer: string
    headerStyle?: SectionStyle
    footerStyle?: SectionStyle
    before: string
    after: string
    logoPosition: 'none' | 'header' | 'before' | 'after' | 'footer'
    logoAlign: 'left' | 'center' | 'right'
    logoWidth: number
    logoPlacement?: 'above' | 'below' | 'beside'
}
export type Draft = { name: string; kind: DocumentKind; layout: Layout; body: JSONContent }
export type Template = Draft & { id: number; revision_id: number; revision: number; author: string | null; created_at: string | null }
export type Catalogue = { templates: Template[]; group_name: string | null; logo_url: string | null }

export function blankTemplate(): Draft {
    return {
        name: '', kind: 'procedure',
        layout: {
            paper: 'A4', orientation: 'portrait', margins: { top: 22, right: 20, bottom: 22, left: 20 },
            fontFamily: 'Arial', fontSize: 11, color: '#08796b',
            header: '{{grupo.nombre}} · {{documento.codigo}}', footer: 'Página {{pagina.actual}} de {{pagina.total}}',
            before: '', after: '', logoPosition: 'header', logoAlign: 'left', logoWidth: 120,
        },
        body: { type: 'doc', content: [{ type: 'paragraph' }] },
    }
}
export function cloneDocument<T>(value: T): T {
    return JSON.parse(JSON.stringify(value))
}
export function copyTemplate({ name, kind, layout, body }: Draft): Draft {
    return cloneDocument({ name: ('Copia de ' + name).slice(0, 120), kind, layout, body })
}
export function draftPayload(draft: Draft | Template) {
    const { name, kind, body, layout } = draft
    return {
        name: name.trim(), kind, layout, body,
        ...('id' in draft ? { id: draft.id, base_revision_id: draft.revision_id } : {}),
    }
}
export function withLayout(latest: Template[], prior?: Template) {
    return prior && !latest.some(t => t.revision_id === prior.revision_id) ? [prior, ...latest] : latest
}
export function pageOverrides(base: Layout, changes: PageSections): PageSections {
    const result: PageSections = {}
    for (const zone of ['header', 'footer'] as const) {
        if (changes[zone] !== undefined && changes[zone] !== base[zone]) result[zone] = changes[zone]
        const key = `${zone}Style` as const
        const style = changes[key]
        const original = base[key]
        if (style && (!original || (Object.keys(style) as (keyof SectionStyle)[]).some(k => style[k] !== original[k]))) {
            result[key] = style
        }
    }
    if (changes.logoPosition !== undefined && changes.logoPosition !== base.logoPosition) result.logoPosition = changes.logoPosition
    if (changes.logoAlign !== undefined && changes.logoAlign !== base.logoAlign) result.logoAlign = changes.logoAlign
    if (changes.logoWidth !== undefined && changes.logoWidth !== base.logoWidth) result.logoWidth = changes.logoWidth
    if (changes.logoPlacement !== undefined && changes.logoPlacement !== (base.logoPlacement ?? 'above')) {
        result.logoPlacement = changes.logoPlacement
    }
    return result
}
export function insertToken(source: string, start: number, end: number, field: string) {
    return source.slice(0,start) + '{{' + field + '}}' + source.slice(end)
}
export function sheetText(source: string, fields: Record<string,string>) {
    return source.replace(/\{\{([a-z]+\.[a-z]+)\}\}/g, (token, field) => fields[field] ?? token)
}
export function sampleFields(name: string, group?: string | null): Record<string,string> {
    return {
        'grupo.nombre': group || fields['grupo.nombre'], 'documento.titulo': name,
        'documento.codigo': 'DOC-001', 'documento.version': '1', 'documento.aprobador': 'Pendiente',
        'documento.vigencia': 'Por definir', 'documento.historial': 'Versión 1 · Borrador',
        'pagina.actual': '…', 'pagina.total': '…',
    }
}
export function meaningful(content?: JSONContent): boolean {
    return !!(content?.type === 'image' || content?.text?.trim() || content?.content?.some(meaningful))
}

export class RevisionConflict extends Error {}

const endpoint = '/evidencias/plantillas'
export async function templateRequest<T>(path = '', payload?: Draft, signal?: AbortSignal): Promise<T> {
    const token = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.slice('XSRF-TOKEN='.length)
    const response = await fetch(endpoint + path, {
        method: payload ? 'POST' : 'GET', signal, cache: 'no-store', redirect: 'error',
        headers: { Accept:'application/json', 'Content-Type':'application/json', 'X-XSRF-TOKEN':decodeURIComponent(token ?? '') },
        body: payload ? JSON.stringify(payload) : undefined,
    })
    if (!response.ok) {
        const data = await response.json().catch(() => ({}))
        if (response.status === 422 && data.errors?.base_revision_id) {
            throw new RevisionConflict('Otra persona guardó una revisión antes que tú. Guarda tus cambios como copia para conservar ambos diseños.')
        }
        const messages = Object.values(data.errors ?? {}).flat()
        throw new Error(response.status === 403 ? 'Tu cuenta no tiene acceso a esta plantilla.'
            : response.status === 409 ? 'Existe una revisión más reciente. Vuelve a abrir Plantillas antes de guardar.'
            : response.status === 413 ? 'La plantilla es demasiado grande. Reduce el tamaño de las imágenes.'
            : response.status === 422 ? String(messages[0] || 'Revisa el contenido y los ajustes de página.')
            : 'No se pudo completar la solicitud. Vuelve a intentarlo.')
    }
    if (path === '/vista') {
        if (!response.headers.get('content-type')?.startsWith('application/pdf')) throw new Error('No se pudo generar la muestra.')
        return await response.blob() as T
    }
    return response.json()
}

export const fields = {
    'grupo.nombre':'Organización', 'documento.codigo':'Código', 'documento.titulo':'Título',
    'documento.version':'Versión', 'documento.vigencia':'Vigencia', 'documento.aprobador':'Aprobador',
    'documento.historial':'Historial',
}
