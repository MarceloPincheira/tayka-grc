import type { Cell, Row } from '../types'

export function coverageName(corporateName: string | null | undefined, companies: { name: string }[]): string {
    return corporateName ?? (companies.length === 1 ? companies[0].name : 'Empresas')
}

export function coverageLabel(coverage: number | null, verified: boolean): string {
    const state = controlStatus({ coverage, verified })
    return { excluded: 'No aplica', progress: 'En proceso', verified: 'Verificado', pending: 'Verificación pendiente' }[state]
}

export const statusLabels = {
    all: 'Todos', pending: 'Por verificar', progress: 'En proceso', verified: 'Verificados', excluded: 'No aplican',
}

export function controlStatus(row: Pick<Row, 'coverage' | 'verified'>): Exclude<keyof typeof statusLabels, 'all'> {
    if (row.coverage === null) return 'excluded'
    if (row.coverage < 100) return 'progress'
    return row.verified ? 'verified' : 'pending'
}

type VisibleScope = Pick<Cell, 'applicable' | 'owner' | 'owner_position_id' | 'review_on' | 'evidence_summary'>

export function controlOwner(cell: Pick<Cell, 'owner' | 'owner_position_id'>) {
    return cell.owner_position_id && cell.owner ? cell.owner : 'Sin asignar'
}

export function visibleSummary(cells: VisibleScope[]) {
    const owners = new Set<string>()
    let review: string | null = null
    let approved = 0
    let required = 0
    for (const cell of cells) {
        if (!cell.applicable) continue
        owners.add(controlOwner(cell))
        if (cell.review_on && (!review || cell.review_on < review)) review = cell.review_on
        approved += cell.evidence_summary.approved
        required += cell.evidence_summary.required
    }
    const owner = owners.size > 1 ? 'Varios responsables' : [...owners][0] ?? '—'
    return { approved, required, owner, review }
}

export function controlDestination(params: URLSearchParams, rows: { cells: { id: number }[] }[]) {
    const ids = params.getAll('decision_id')
    if (ids.length !== 1 || !/^[1-9]\d*$/.test(ids[0])) return
    const id = Number(ids[0])
    if (Number.isSafeInteger(id) && rows.some(row => row.cells.some(cell => cell.id === id))) return id
}

// Las evaluaciones llegan de más reciente a más antigua.
export function linkedDocuments(history: Pick<Cell['history'][number], 'document_version_id' | 'document_previewable' | 'created_at'>[]) {
    const seen = new Set<number>()
    return history.filter((item): item is typeof item & { document_version_id: number } => {
        if (!item.document_version_id || seen.has(item.document_version_id)) return false
        seen.add(item.document_version_id)
        return true
    })
}
