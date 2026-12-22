import { normalizeSearch } from '../Risk/models'

export type Entry = { id: number, name: string }
export type Mapping = Entry & { columns: { field: string, header: string }[] }
export type Batch = { id: number, template_id: number, created_at: string, reverted_at: string | null }

export function filterBatches<T extends Pick<Batch, 'id' | 'template_id'>>(batches: T[], templates: Entry[], query: string) {
    const term = normalizeSearch(query)
    if (!term) return batches
    if (/^#?\d+$/.test(term)) return batches.filter(item => item.id === Number(term.replace(/^#/, '')))
    const matches = new Set(templates.filter(item => normalizeSearch(item.name).includes(term)).map(item => item.id))
    return batches.filter(item => matches.has(item.template_id))
}

export type Row = {
    number: number
    key: string
    fields: Record<string, string>
    before: Record<string, string | number> | null
    done?: number
    choices: Record<string, string>
    choice?: string
    error: string | null
}
export type Plan = Pick<Batch, 'id' | 'template_id' | 'reverted_at'> & {
    revision: string
    rows: Row[]
    protected: number[]
}
