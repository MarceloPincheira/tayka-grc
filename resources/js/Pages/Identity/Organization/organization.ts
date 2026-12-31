import type { GroupLogo } from './groupLogo'

export type Entry = { id: number, name: string }
export type Company = Entry & { country: string, revision: string }
export type Person = Entry & { contact: string | null, terminated_at: string | null, revision: string }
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
export type HeldPosition = Pick<Assignment, 'company_id' | 'position_id'>
export type Vacancy = { company_id: number | null, company: string | null, position_id: number, position: string }
export function assignmentDraft(vacancy?: Pick<Vacancy, 'position_id' | 'company_id'>, personId?: number) {
    return {
        company_id: vacancy?.company_id ?? null, position_id: vacancy?.position_id ?? null,
        area_id: null as number | null, function_id: null as number | null,
        person_id: personId ?? null, replaces_id: null as number | null, starts_at: '', ends_at: '',
    }
}
export type Catalog = 'areas' | 'positions' | 'functions'
export type CatalogEntry = Entry & { description: string | null, duties?: string | null, revision: number }
export type PositionFunction = Pick<Assignment, 'position_id' | 'function_id'>
export const catalogs = {
    areas: { singular: 'Área', label: 'Áreas', create: 'Nueva área', edit: 'Editar área', key: 'area_id', example: 'Seguridad de la información', hint: 'Indica qué procesos abarca el área.' },
    positions: { singular: 'Cargo', label: 'Cargos', create: 'Nuevo cargo', edit: 'Editar cargo', key: 'position_id', example: 'Oficial de seguridad', hint: 'Resume el objetivo del puesto.' },
    functions: { singular: 'Función', label: 'Funciones', create: 'Nueva función', edit: 'Editar función', key: 'function_id', example: 'Revisar accesos', hint: 'Describe la actividad, su frecuencia y el resultado esperado.' },
} as const
export function catalogFromQuery(value: string | null): Catalog {
    return value === 'positions' || value === 'functions' ? value : 'areas'
}
export function normalize(text: string) {
    return text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '')
}
export function rosterLabels(holdings: Map<number, HeldPosition[]> | undefined, companies: Entry[], positions?: Entry[]) {
    const labels = new Map<number, string[]>()
    if (!holdings || !positions) return labels
    const company = new Map(companies.map(item => [item.id, item.name]))
    const position = new Map(positions.map(item => [item.id, item.name]))
    for (const [id, held] of holdings) {
        labels.set(id, held.map(item => position.get(item.position_id) + ' · ' + company.get(item.company_id)))
    }
    return labels
}
export function searchRoster<T extends Entry>(people: T[], query: string, labels: Map<number, string[]>) {
    const term = normalize(query.trim())
    return term ? people.filter(person => normalize(person.name).includes(term)
        || labels.get(person.id)?.some(item => normalize(item).includes(term))) : people
}
export function rosterProfile<T extends Entry>(matches: T[], selected?: number): T | undefined {
    return selected === undefined ? matches[0] : matches.find(item => item.id === selected)
}
export function searchAfterRename(query: string, ...fields: string[]) {
    return normalize(fields.join(' ')).includes(normalize(query.trim())) ? query : ''
}
export function filterCatalog(entries: CatalogEntry[], query: string) {
    const search = normalize(query.trim())
    return search ? entries.filter(item => normalize([item.name, item.description, item.duties].join(' ')).includes(search)) : entries
}
export type Distribution = {
    consulted_position_ids: number[]
    informed_position_ids: number[]
    excluded_position_ids: number[]
    inform_all_others: boolean
}
export type Resource = Entry & Partial<Distribution> & {
    company_id?: number
    owner_position_id?: number | null
    custodian_position_id?: number | null
    consulted_position_id?: number | null
    informed_position_id?: number | null
}
export type Kind = 'suppliers' | 'assets' | 'clients' | 'processes'
export type Activity = Period & Partial<Distribution> & {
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
    informed_snapshot?: number[] | null
}
export type Pending = Entry & { owner_id: number | null, due_on: string | null, kind: string }
export interface Directory {
    corporateGroup: { name: string | null, revision: number, registration_company_id: number | null }
    canManageGroupScope: boolean
    groupLogo: GroupLogo | null
    people: Person[]
    users: User[]
    companies: Company[]
    employments: Employment[]
    functional: boolean
    bootstrap: boolean
    assignments: Assignment[]
    positionFunctions: PositionFunction[]
    catalogs: Record<Catalog, CatalogEntry[]>
    resources: Record<Kind, Resource[]>
    raci: Activity[]
    pending: Pending[]
    vacancies: Vacancy[]
}

export const organizationTitles = {
    personas: 'Personas y cuentas', empresas: 'Empresas', catalogos: 'Áreas y cargos',
    asignaciones: 'Asignaciones', raci: 'Responsabilidades', reasignacion: 'Responsabilidades',
}
export function organizationTab(params: URLSearchParams, functional: boolean): keyof typeof organizationTitles {
    const tab = params.get('tab')
    if (tab === 'empresas') return tab
    if (functional) {
        if (tab === 'asignaciones' && params.has('catalog')) return 'catalogos'
        if (tab === 'catalogos' || tab === 'asignaciones' || tab === 'raci' || tab === 'reasignacion') return tab
    }
    return 'personas'
}
export function profileFromQuery(params: URLSearchParams, people: Pick<Person, 'id'>[], users: Pick<User, 'id' | 'person_id'>[]) {
    const requested = [...params.getAll('persona'), ...params.getAll('cuenta')]
    if (requested.length !== 1 || !/^[1-9]\d*$/.test(requested[0])) return
    const key = Number(requested[0])
    if (!Number.isSafeInteger(key)) return
    const id = params.has('persona') ? key : users.find(user => user.id === key)?.person_id
    return people.find(person => person.id === id)?.id
}

export const roles: Record<string, string> = {
    oficial: 'Oficial de seguridad', tecnico: 'Administración técnica', arranque: 'Arranque', comite: 'Integrante del comité',
}

export function nameOf(entries: Entry[], id: number) {
    return entries.find(item => item.id === id)?.name ?? (id ? '#' + id : 'Sin empresa')
}
export function instant(value: string) {
    return new Date(value.replace(' ', 'T').replace(/(T[\d:.]+[+-]\d\d)$/, '$1:00')).valueOf()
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
export function filterAssignments(assignments: Assignment[], person: number | undefined, company: number | null, state: string) {
    return assignments.filter(item => (person === undefined || item.person_id === person)
        && (company === null || item.company_id === company) && (!state || period(item) === state))
}
export function currentHolders(assignments: Assignment[], people: Pick<Person, 'id' | 'terminated_at'>[]) {
    const active = new Set(people.filter(p => !p.terminated_at || instant(p.terminated_at) > Date.now()).map(p => p.id))
    const byCompany = new Map<number, Set<number>>()
    const byPerson = new Map<number, HeldPosition[]>()
    for (const assignment of assignments) {
        const { company_id, position_id, person_id } = assignment
        if (!company_id || !active.has(person_id) || period(assignment) !== 'Vigente') continue
        const holders = byCompany.get(company_id) ?? new Set<number>()
        holders.add(person_id)
        byCompany.set(company_id, holders)
        const positions = byPerson.get(person_id) ?? []
        if (positions.some(item => item.company_id === company_id && item.position_id === position_id)) continue
        positions.push({ company_id, position_id })
        byPerson.set(person_id, positions)
    }
    return { byCompany, byPerson }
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
