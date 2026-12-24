import { computed } from 'vue'
import { useTableSort } from '../../../Design/tableSort'
import { matches, stateNames, type EvidenceItem, type RequestScope } from '../types'
import { evidenceStep } from '../../../priorities'

export type Batch = { key: string, total: number, approved: number, visible: EvidenceItem[] }
export type RequestFilters = {
    company?: number; control?: string; owner?: string
    from?: string; until?: string; dueFrom?: string; dueUntil?: string
}

export function describeControlScopes(decisions: RequestScope[]) {
    const controls = new Map<number, number>()
    const periods = new Map<string, number>()
    const scopeKey = (row: RequestScope) => row.control_id + ':' + row.scope_label
    for (const row of decisions) {
        controls.set(row.control_id, (controls.get(row.control_id) ?? 0) + 1)
        const key = scopeKey(row)
        periods.set(key, (periods.get(key) ?? 0) + 1)
    }

    return decisions.map(row => ({
        ...row,
        scopeDetail: (controls.get(row.control_id) ?? 0) > 1 ? row.scope_label : '',
        showPeriod: (periods.get(scopeKey(row)) ?? 0) > 1,
    }))
}

export function requestScopes(decisions: RequestScope[], initial?: number, requireInitial = false) {
    if (requireInitial && !decisions.some(row => row.id === initial)) return []
    const scopes = describeControlScopes(decisions).map(row => ({ ...row, required: requireInitial && row.id === initial }))
    return initial ? scopes.sort((a, b) => Number(b.id === initial) - Number(a.id === initial)) : scopes
}

export function requestOwner(item: EvidenceItem) {
    if (item.owner_position_id !== null) return item.owner
    return item.is_mine ? 'Asignada a ti' : 'Asignación personal'
}

export function ownerKey(item: EvidenceItem) {
    return item.owner_position_id === null ? (item.is_mine ? 'mine' : 'personal') : String(item.owner_position_id)
}

function reviewable(item: EvidenceItem) {
    const latest = item.versions[0]
    return item.status === 'review' && item.can_review && latest?.status === 'review' && !latest.damaged_at
}

export function requestStep(item: EvidenceItem) {
    return evidenceStep(item.status, item.can_submit, reviewable(item))
}

export function requestAction(item: EvidenceItem) {
    return requestStep(item) ?? 'Ver detalle'
}

export function approvalUntil(item: EvidenceItem) {
    const latest = item.versions[0]
    return item.status === 'approved' && latest?.status === 'approved' && !latest.damaged_at ? latest.valid_until : null
}

function within(date: string | null, today: string, days: number) {
    return !!date && date >= today && Date.parse(date) - Date.parse(today) <= days * 86_400_000
}

export function hasStatus(item: EvidenceItem, status: string, today: string) {
    switch (status) {
        case 'late': return item.late
        case 'toReview': return reviewable(item)
        case 'upcoming': return ['open', 'observed'].includes(item.status) && within(item.due_on, today, 7)
        case 'expiring': return within(approvalUntil(item), today, 30)
        default: return !status || item.status === status
    }
}

export function matchesRequest(row: EvidenceItem, search: string, filters: RequestFilters) {
    if ((filters.from && filters.until && filters.from > filters.until)
        || (filters.dueFrom && filters.dueUntil && filters.dueFrom > filters.dueUntil)) return false
    return (!filters.company || row.company_id === filters.company)
        && (!filters.control || row.code === filters.control)
        && (!filters.owner || ownerKey(row) === filters.owner)
        && (!filters.from || row.period_until >= filters.from)
        && (!filters.until || row.period_from <= filters.until)
        && (!filters.dueFrom || row.due_on >= filters.dueFrom)
        && (!filters.dueUntil || row.due_on <= filters.dueUntil)
        && (!search || matches([row.code, row.control_name, row.title, row.company, requestOwner(row), row.service].join(' '), search))
}

function byPriority(a: EvidenceItem, b: EvidenceItem) {
    return Number(b.late) - Number(a.late)
        || Number(a.status === 'approved') - Number(b.status === 'approved')
        || (approvalUntil(a) || a.due_on).localeCompare(approvalUntil(b) || b.due_on)
}

export function requestBatches(items: EvidenceItem[], search: string, status: string, filters: RequestFilters = {}, today = '') {
    const groups = new Map<string, Batch>()
    for (const row of items) {
        const key = [row.schedule_id, row.period_from, row.owner_position_id].join('-')
        const batch: Batch = groups.get(key) ?? { key, total: 0, approved: 0, visible: [] }
        groups.set(key, batch)
        batch.total++
        if (row.status === 'approved') batch.approved++
        if (!matchesRequest(row, search, filters) || !hasStatus(row, status, today)) continue
        batch.visible.push(row)
    }
    const batches = [...groups.values()].filter(batch => batch.visible.length)
    if (today) {
        for (const batch of batches) batch.visible.sort(byPriority)
        batches.sort((a, b) => byPriority(a.visible[0], b.visible[0]))
    }
    return batches
}

/** Ordena dentro de cada lote y coloca el lote según su primera solicitud visible. */
export function useRequestOrder(batches: () => Batch[]) {
    const order = useTableSort(() => batches().flatMap(batch => batch.visible.map(item => ({ batch, item }))), {
        request: ({ item }) => [item.title, requestOwner(item), item.period_from],
        control: ({ item }) => [item.code, item.company, item.service],
        date: ({ item }) => approvalUntil(item) ?? item.due_on,
        status: ({ item }) => stateNames[item.status],
        action: ({ item }) => [requestAction(item), item.code, item.company],
    })
    const rows = computed(() => {
        const groups = new Map<string, Batch>()
        for (const { batch, item } of order.rows.value) {
            const group = groups.get(batch.key)
            if (group) group.visible.push(item)
            else groups.set(batch.key, { ...batch, visible: [item] })
        }
        return [...groups.values()]
    })
    return { ...order, rows }
}

export function reviewPosition(rows: EvidenceItem[], id: number) {
    const index = rows.findIndex(row => row.id === id)
    if (index < 0) return
    return { item: rows[index], index, previous: rows[index - 1]?.id, next: rows[index + 1]?.id }
}
