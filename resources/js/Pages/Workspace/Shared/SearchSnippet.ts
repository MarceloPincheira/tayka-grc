import { h, type FunctionalComponent } from 'vue'

export type SearchResult = {
    label: string
    name: string
    company: string | null
    url: string
    status?: string
    page?: number
    unit?: 'Página' | 'Hoja' | 'Unidad'
    method?: string
    control?: string | null
    period?: string
    semantic?: boolean
    snippet?: { text: string; match: boolean }[]
}

export const SearchSnippet: FunctionalComponent<Pick<SearchResult, 'snippet' | 'semantic' | 'page' | 'unit' | 'method' | 'control' | 'period'>> = ({ snippet = [], semantic, page, unit = 'Página', method, control, period }) => {
    if (!page && !semantic && !snippet.length) return null

    // El texto de un archivo se trata como contenido literal, incluso en las coincidencias.
    const content = snippet.map(part => part.match
        ? h('mark', { class: 'rounded-sm bg-warning-soft font-bold text-ink' }, part.text)
        : part.text)
    if (semantic) {
        content.unshift(h('span', {
            class: 'inline-block max-w-full rounded-md bg-info-soft px-1.5 text-xs leading-5 font-semibold text-info',
        }, 'Por significado'), ' ')
    }
    if (page) {
        const citation = [control, period, unit + ' ' + page, method === 'ocr' ? 'OCR' : 'Texto extraído']
        content.unshift(h('span', { class: 'block text-xs font-semibold text-ink' }, citation.filter(Boolean).join(' · ')))
    }
    return h('span', { class: 'block min-w-0 text-[13px] leading-5 wrap-anywhere text-muted' }, content)
}
