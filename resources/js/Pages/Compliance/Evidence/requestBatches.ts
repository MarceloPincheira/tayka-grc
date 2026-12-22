import { matches, type EvidenceItem } from '../types'

type Batch = { key: string, total: number, approved: number, visible: EvidenceItem[] }

export function requestBatches(items: EvidenceItem[], search: string, status: string) {
    const groups = new Map<string, Batch>()
    for (const row of items) {
        const key = [row.schedule_id, row.period_from, row.owner_position_id].join('-')
        const batch: Batch = groups.get(key) ?? { key, total: 0, approved: 0, visible: [] }
        groups.set(key, batch)
        batch.total++
        if (row.status === 'approved') batch.approved++
        if (!matches([row.code, row.title, row.company, row.owner, row.service].join(' '), search)) continue
        if (status && (status === 'late' ? !row.late : row.status !== status)) continue
        batch.visible.push(row)
    }
    return [...groups.values()].filter(batch => batch.visible.length)
}

export function reviewPosition(rows: EvidenceItem[], id: number) {
    const index = rows.findIndex(row => row.id === id)
    if (index < 0) return
    return { item: rows[index], index, previous: rows[index - 1]?.id, next: rows[index + 1]?.id }
}
