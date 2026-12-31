import { matches, type Cell, type RequestScope } from '../types'

export type ControlTarget = Omit<RequestScope, 'label' | 'scope_id'> & { required?: boolean; label?: string; company?: string }
export type ControlGroup = ReturnType<typeof groupControlTargets>[number]
type TargetCell = Pick<Cell, 'id' | 'control_id' | 'company_id' | 'code' | 'name' | 'company' | 'service' | 'period_from' | 'period_until'>

export function cellTarget(cell: TargetCell): ControlTarget {
    return {
        id: cell.id, control_id: cell.control_id, company_id: cell.company_id, company: cell.company,
        control_label: cell.code + ' · ' + cell.name, scope_label: cell.company + ' · ' + cell.service,
        period_from: cell.period_from, period_until: cell.period_until,
    }
}

function groupBy(rows: ControlTarget[], field: 'control_id' | 'company_id') {
    const groups = new Map<number, ControlTarget[]>()
    for (const row of rows) {
        const key = row[field]
        const list = groups.get(key)
        if (list) list.push(row)
        else groups.set(key, [row])
    }
    return [...groups].map(([id, targets]) => ({ id, targets }))
}

export function groupControlTargets(rows: ControlTarget[], search = '') {
    const visible = search.trim() ? rows.filter(row =>
        matches(row.control_label + ' ' + (row.label ?? row.scope_label), search)) : rows
    return groupBy(visible, 'control_id').map(control => ({
        ...control, label: control.targets[0].control_label,
        companies: groupBy(control.targets, 'company_id').map(company => ({
            ...company, label: company.targets[0].company ?? company.targets[0].scope_label.split(' · ')[0],
        })),
    }))
}

export function targetState(selected: Set<number>, rows: ControlTarget[], limit = Infinity) {
    const count = rows.filter(row => selected.has(row.id)).length
    const exceeds = selected.size + rows.length - count > limit
    const checked = count === rows.length
    return { count, checked, partial: count > 0 && !checked, exceeds, disabled: exceeds || rows.every(row => row.required) }
}

export function toggleTargets(selected: number[], rows: ControlTarget[], checked: boolean, limit = Infinity) {
    const next = new Set(selected)
    for (const row of rows) {
        if (row.required) continue
        if (checked) next.add(row.id)
        else next.delete(row.id)
    }
    return next.size > limit && checked ? selected : [...next]
}
