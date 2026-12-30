import type { ComputedRef } from 'vue'
import { useTableSort } from '../../../Design/tableSort'
import type { Directory, Entry, Kind } from './organization'

export const kinds: Record<Kind, string> = { assets: 'Activo', processes: 'Proceso', suppliers: 'Proveedor', clients: 'Cliente' }
export const roles = {
    responsible_position_id: 'R · Ejecuta',
    accountable_position_id: 'A · Responde por el resultado',
    consulted_position_id: 'C · Se consulta',
    informed_position_id: 'I · Se informa',
} as const
export type RoleKey = keyof typeof roles
const roleKeys = Object.keys(roles) as RoleKey[]

function byId<T extends Entry>(entries: T[]) {
    return new Map(entries.map(entry => [entry.id, entry]))
}

function normalize(text: string) {
    return text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '')
}

export function buildMatrix(data: Directory, query: string, history: boolean, kind: Kind | '') {
    const activities = data.raci.filter(item => (history || !item.ends_at) && (!kind || kind === item.type))
    if (!activities.length) return { columns: [], rows: [] }

    const search = normalize(query.trim())
    const positions = byId(data.catalogs.positions)
    const companies = byId(data.companies)
    const resources = {
        assets: byId(data.resources.assets),
        processes: byId(data.resources.processes),
        suppliers: byId(data.resources.suppliers),
        clients: byId(data.resources.clients),
    }
    const visible = activities
        .map(item => {
            const entry = resources[item.type].get(item.resource_id)
            const resource = entry?.name ?? '#' + item.resource_id
            const company = entry?.company_id ? companies.get(entry.company_id)?.name ?? '#' + entry.company_id : null
            return { item, resource, company }
        })
        .filter(({ item, resource, company }) => {
            if (!search) return true
            const names = roleKeys.map(key => {
                const id = item[key]
                return id === null ? null : positions.get(id)?.name
            })
            return [item.activity, resource, company, ...names].some(name => name && normalize(name).includes(search))
        })

    const used = new Set(visible.flatMap(({ item }) => roleKeys.map(key => item[key])))
    const columns = data.catalogs.positions.filter(position => used.has(position.id)).map(({ id, name }) => ({ id, name }))
    const rows = visible.map(row => ({
        ...row,
        cells: columns.map(column => roleKeys.filter(key => row.item[key] === column.id)),
        pending: roleKeys.filter(key => {
            const id = row.item[key]
            return id === null || !positions.has(id)
        }),
    }))
    return { columns, rows }
}

export function useRaciSort(matrix: ComputedRef<ReturnType<typeof buildMatrix>>) {
    return useTableSort(() => matrix.value.rows, ({ item, resource, company }, column) => {
        if (column === 'activity') return [item.activity, resource, company, item.starts_at]
        return roleKeys.filter(key => item[key] === Number(column)).map(key => roles[key][0]).join('')
    })
}
