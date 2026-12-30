export type Indicator = {
    id: number; company_id: number; name: string; unit: string; kind: string
    threshold: string | null; direction: string | null; objective: string | null
    editable: boolean; can_measure?: boolean; has_measurements: boolean; metric: string | null; can_calculate: boolean; can_view_source: boolean
    history: { id: number; period: string; value: string; period_from: string | null; metric: string | null }[]
}

export type IndicatorMetric = { key: string; label: string; description: string; unit: string; companies: number[] }
export type Company = { id: number; name: string; country: string }
export type Notice = {
    id: number
    message: string
    action: string | null
    hint?: string | null
    read_at?: string | null
    created_at: string
}
export type Pagination<T> = { data: T[]; prev_page_url: string | null; next_page_url: string | null; current_page: number }
export const dateTime = (input: string) => new Intl.DateTimeFormat('es-CL', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(input))
export const calendarDate = (input: string | null) => input ? input.slice(0,10).split('-').reverse().join('/') : 'Sin fecha'
export const lookup = (values: {id: number;name: string}[], id: number | string) => values.find(row=>row.id===Number(id))?.name ?? 'Sin asignar'

// Se admiten decimales en castellano y con punto, sin separadores de miles.
export const decimalValue = (input: string) => input.trim().replace(',', '.')
export const searchText = (text: string) => text.trim().normalize('NFD').replace(/\p{M}/gu, '').toLocaleLowerCase('es')

/** Solo preservamos los filtros aplicados. La presentación no decide los permisos. */
export function controlLink(id: number, filters: Record<string, string | number | null>) {
    return controlsLink(new URLSearchParams({ control_id: String(id) }), filters)
}

export function maturityLink(filters: Record<string, string | number | null>) {
    return controlsLink(new URLSearchParams({ tab: 'madurez' }), filters)
}

function controlsLink(query: URLSearchParams, filters: Record<string, string | number | null>) {
    for (const [from, to] of Object.entries({ country: 'country', company: 'company_id', scope: 'scope_id', until: 'date' })) {
        const value = filters[from]
        if (value) query.set(to, String(value))
    }
    return '/controles?' + query.toString()
}
