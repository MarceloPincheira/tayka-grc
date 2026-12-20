export type Entry = { id: number, name: string }
export type Company = Entry & { country: string }
export type Person = Entry & { contact: string | null, terminated_at: string | null }
export type Account = Entry & { roles: string[], review_due_since: string | null, active: boolean }
export type User = Account & {
    person_id: number | null
    email: string
    confirmed: boolean
    can_reset: boolean
    can_terminate: boolean
}
export type Period = { id: number, starts_at: string, ends_at: string | null }
export type Employment = Period & { person_id: number, company_id: number }
export type Assignment = Employment & { area_id: number, position_id: number, function_id: number }
export type Catalog = 'areas' | 'positions' | 'functions'
export type CatalogEntry = Entry & { description: string | null, revision: number }
export const catalogs = {
    areas: { singular: 'Área', label: 'Áreas', create: 'Nueva área', edit: 'Editar área', key: 'area_id', example: 'Seguridad de la información', hint: 'Indica qué procesos abarca el área.' },
    positions: { singular: 'Cargo', label: 'Cargos', create: 'Nuevo cargo', edit: 'Editar cargo', key: 'position_id', example: 'Oficial de seguridad', hint: 'Resume las responsabilidades del cargo.' },
    functions: { singular: 'Función', label: 'Funciones', create: 'Nueva función', edit: 'Editar función', key: 'function_id', example: 'Revisar accesos', hint: 'Describe la actividad, su frecuencia y el resultado esperado.' },
} as const
export function catalogFromQuery(value: string | null): Catalog {
    return value === 'positions' || value === 'functions' ? value : 'areas'
}
export function filterCatalog(entries: CatalogEntry[], query: string) {
    const normalize = (text: string) => text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '')
    const search = normalize(query.trim())
    return search ? entries.filter(item => normalize(item.name + ' ' + (item.description ?? '')).includes(search)) : entries
}
export type Resource = Entry & { company_id?: number }
export type Kind = 'suppliers' | 'assets' | 'clients'
export type Activity = Period & {
    type: Kind
    activity: string
    resource_id: number
    responsible_position_id: number | null
    responsible_id: number | null
    accountable_position_id: number | null
    accountable_id: number | null
    consulted_position_id: number | null
    consulted_id: number | null
    informed_position_id: number | null
    informed_id: number | null
}
export type Shift = Period & {
    service_id: number
    severity: string
    primary_id: number
    substitute_id: number
    escalation_id: number
}
export type Pending = Entry & { owner_id: number | null, due_on: string | null, kind: string }
export interface Directory {
    people: Person[]
    users: User[]
    companies: Company[]
    employments: Employment[]
    functional: boolean
    bootstrap: boolean
    assignments: Assignment[]
    catalogs: Record<Catalog, CatalogEntry[]>
    resources: Record<Kind | 'services', Resource[]>
    raci: Activity[]
    duties: Shift[]
    eligibleContacts: number[]
    pending: Pending[]
    vacancies: { company_id: number | null, company: string | null, position_id: number, position: string }[]
}

export const roles: Record<string, string> = {
    oficial: 'Oficial de seguridad', tecnico: 'Administración técnica', arranque: 'Arranque', comite: 'Integrante del comité',
}

export function nameOf(entries: Entry[], id: number) {
    return entries.find(item => item.id === id)?.name ?? (id ? '#' + id : 'Sin empresa')
}
export function instant(value: string) {
    return new Date(value.replace(' ', 'T').replace(/([+-]\d\d)$/, '$1:00')).valueOf()
}
export function dateTime(value: string | null) {
    if (!value) return 'Sin término'
    return new Intl.DateTimeFormat('es-CL', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'UTC' }).format(instant(value))
}
export function period(item: Period) {
    if (item.ends_at && instant(item.ends_at) <= instant(item.starts_at)) return 'Cancelada'
    if (item.ends_at && instant(item.ends_at) <= Date.now()) return 'Finalizada'
    return instant(item.starts_at) > Date.now() ? 'Programada' : 'Vigente'
}
export function grantStatus(item: Period & {
    status: string, action: string, resource: string, resource_id: number | null,
    inventory_type: string | null, company_id: number | null,
}, now = Date.now()) {
    if (['granted', 'verification', 'pending', 'committee'].includes(item.status)) {
        if (item.ends_at && instant(item.ends_at) <= now) return 'expired'
        if (item.resource === 'inventory' && item.resource_id && (!item.inventory_type || !item.company_id || item.action !== 'view')) return 'ambiguous'
    }
    if (item.status === 'granted' && item.action === 'remove') return 'removed'
    return item.status === 'granted' && instant(item.starts_at) > now ? 'scheduled' : item.status
}
export function interval(item: Period) {
    return dateTime(item.starts_at) + ' — ' + dateTime(item.ends_at) + ' · UTC'
}
