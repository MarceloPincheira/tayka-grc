import { computed, type ComputedRef } from 'vue'
import { useTableSort } from '../../../Design/tableSort'
import { positionConflict } from '../../../positionConflict'
import { normalize, type Activity, type Directory, type Distribution, type Entry, type Kind, type Resource } from './organization'

export const kinds: Record<Kind, string> = { assets: 'Activo', processes: 'Proceso', suppliers: 'Proveedor', clients: 'Cliente' }
export const roles = {
    responsible_position_id: 'R · Ejecuta',
    accountable_position_id: 'A · Responde por el resultado',
    consulted_position_id: 'C · Se consulta',
    informed_position_id: 'I · Se informa',
} as const
export type RoleKey = keyof typeof roles
export const allOthersLabel = 'Todos los demás cargos'
const roleKeys = Object.keys(roles) as RoleKey[]

function byId<T extends Entry>(entries: T[]) {
    return new Map(entries.map(entry => [entry.id, entry]))
}

const trackedInventoryRoles = ['responsible_position_id', 'accountable_position_id'] as const

export type InventoryItem = Pick<Activity, RoleKey | 'resource_id'> & Distribution & {
    automatic: true
    id: string
    type: 'assets' | 'processes' | 'suppliers'
}
export type MatrixItem = InventoryItem | (Activity & { automatic?: false })
export type InformationMode = 'none' | 'specific' | 'all'

function distribution(source: Resource | Activity | InventoryItem | undefined): Distribution {
    const single = (id?: number | null) => id == null ? [] : [id]
    return {
        consulted_position_ids: source?.consulted_position_ids?.slice() ?? single(source?.consulted_position_id),
        informed_position_ids: source?.informed_position_ids?.slice() ?? single(source?.informed_position_id),
        excluded_position_ids: source?.excluded_position_ids?.slice() ?? [],
        inform_all_others: source?.inform_all_others ?? false,
    }
}

export function activityDraft(item: Activity | undefined, kind: Kind | '') {
    return {
        previous_id: item?.id ?? null,
        type: item?.type ?? (kind || 'assets'),
        resource_id: item?.resource_id ?? null,
        activity: item?.activity ?? '',
        responsible_position_id: item?.responsible_position_id ?? null,
        accountable_position_id: item?.accountable_position_id ?? null,
        ...distribution(item),
    }
}

export function inventoryDraft(item: InventoryItem) {
    return {
        owner_position_id: item.accountable_position_id,
        custodian_position_id: item.responsible_position_id,
        ...distribution(item),
        previous_owner_position_id: item.accountable_position_id,
        previous_custodian_position_id: item.responsible_position_id,
        previous_consulted_position_ids: [...item.consulted_position_ids],
        previous_informed_position_ids: [...item.informed_position_ids],
        previous_excluded_position_ids: [...item.excluded_position_ids],
        previous_inform_all_others: item.inform_all_others,
    }
}

export function exclusionDraft(item: MatrixItem, position: number) {
    const draft = item.automatic ? inventoryDraft(item) : activityDraft(item, '')
    draft.excluded_position_ids.push(position)
    return draft
}

export function setInformationMode(draft: Distribution, mode: InformationMode) {
    draft.inform_all_others = mode === 'all'
    if (mode !== 'specific') draft.informed_position_ids = []
    if (mode !== 'all') draft.excluded_position_ids = []
}

export function recipients(positions: Entry[], draft: Distribution, reserved: (number | null)[]) {
    if (draft.inform_all_others) {
        return otherPositions(positions, [...reserved, ...draft.consulted_position_ids, ...draft.excluded_position_ids])
    }
    const ids = new Set(draft.informed_position_ids)
    return positions.filter(p => ids.has(p.id))
}

function inventoryItem(type: InventoryItem['type'], entry: Resource): InventoryItem {
    return {
        automatic: true, type, resource_id: entry.id,
        id: type + '-' + entry.id,
        responsible_position_id: entry.custodian_position_id ?? null,
        accountable_position_id: entry.owner_position_id ?? null,
        consulted_position_id: entry.consulted_position_id ?? null,
        informed_position_id: entry.informed_position_id ?? null,
        ...distribution(entry),
    }
}

export function otherPositions(positions: Entry[], excluded: (number | null)[]) {
    const taken = new Set(excluded)
    return positions.filter(position => !taken.has(position.id))
}

function assignments(item: MatrixItem, positions: Entry[]) {
    const result = new Map<number, RoleKey[]>()
    const add = (key: RoleKey, id: number | null) => {
        if (id !== null) result.set(id, [...(result.get(id) ?? []), key])
    }
    add('responsible_position_id', item.responsible_position_id)
    add('accountable_position_id', item.accountable_position_id)
    const draft = distribution(item)
    for (const id of draft.consulted_position_ids) add('consulted_position_id', id)
    if (!draft.inform_all_others) {
        for (const id of draft.informed_position_ids) add('informed_position_id', id)
        return result
    }
    // Las excepciones siguen visibles como columnas incluso si ninguna otra fila usa ese cargo.
    for (const id of draft.excluded_position_ids) {
        if (!result.has(id)) result.set(id, [])
    }
    const informed = !item.automatic && item.ends_at
        ? item.informed_snapshot ?? []
        : recipients(positions, draft, [item.responsible_position_id, item.accountable_position_id]).map(position => position.id)
    for (const id of informed) {
        if (!result.has(id)) add('informed_position_id', id)
    }
    return result
}

function matrixItems(data: Directory, history: boolean, kind: Kind | ''): MatrixItem[] {
    const items: MatrixItem[] = data.raci.filter(item => (history || !item.ends_at) && (!kind || kind === item.type))
    for (const type of ['assets', 'processes', 'suppliers'] as const) {
        if (kind && kind !== type) continue
        for (const entry of data.resources[type]) items.push(inventoryItem(type, entry))
    }
    return items
}

export function buildMatrix(data: Directory, query: string, history: boolean, kind: Kind | '', reviewOnly = false) {
    const items = matrixItems(data, history, kind)
    const search = normalize(query.trim())
    const positions = byId(data.catalogs.positions)
    const companies = byId(data.companies)
    const resources = {
        assets: byId(data.resources.assets),
        processes: byId(data.resources.processes),
        suppliers: byId(data.resources.suppliers),
        clients: byId(data.resources.clients),
    }
    const visible = items
        .map(item => {
            const entry = resources[item.type].get(item.resource_id)
            const resource = entry?.name ?? '#' + item.resource_id
            const companyId = entry?.company_id
            const company = companyId ? companies.get(companyId)?.name ?? '#' + companyId : null
            const conflict = (item.automatic || !item.ends_at)
                && positionConflict(item.accountable_position_id, item.responsible_position_id)
            return { item, resource, company, conflict, assigned: assignments(item, data.catalogs.positions) }
        })
        .filter(({ item, resource, company, conflict, assigned }) => {
            if (reviewOnly && !conflict) return false
            if (!search) return true
            const detail = item.automatic ? null : item.activity
            const rule = item.inform_all_others ? allOthersLabel : null
            return [detail, resource, company, rule].some(name => name && normalize(name).includes(search))
                || [...assigned.keys()].some(id => normalize(positions.get(id)?.name ?? '').includes(search))
        })

    const used = new Set(visible.flatMap(({ assigned }) => [...assigned.keys()]))
    const columns = data.catalogs.positions.filter(position => used.has(position.id)).map(({ id, name }) => ({ id, name }))
    const rows = visible.map(({ assigned, ...row }) => ({
        ...row,
        cells: columns.map(column => assigned.get(column.id) ?? []),
        pending: (row.item.automatic ? trackedInventoryRoles : roleKeys).filter(key => {
            if (key === 'informed_position_id') {
                if (row.item.inform_all_others) return false
                if (!row.item.automatic && !row.item.informed_id && row.item.informed_position_ids?.length === 0) return false
            }
            const id = row.item[key]
            return id === null || !positions.has(id)
        }),
    }))
    return { columns, rows }
}

export function useRaciSort(matrix: ComputedRef<ReturnType<typeof buildMatrix>>) {
    const indices = computed(() => new Map(matrix.value.columns.map((column, i) => [String(column.id), i])))
    return useTableSort(() => matrix.value.rows, ({ item, resource, company, cells }, column) => {
        if (column === 'activity') return item.automatic
            ? [resource, company]
            : [item.activity, resource, company, item.starts_at]
        const index = indices.value.get(column)
        if (index === undefined) return ''
        if (!cells[index].length && item.excluded_position_ids?.includes(Number(column))) return 'Excluido'
        return cells[index].map(key => roles[key][0]).join('')
    })
}
