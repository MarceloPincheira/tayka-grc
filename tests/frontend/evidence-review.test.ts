import { expect, it } from 'vitest'
import { requestBatches, reviewPosition } from '../../resources/js/Pages/Compliance/Evidence/requestBatches'
import type { EvidenceItem } from '../../resources/js/Pages/Compliance/types'

const requests: EvidenceItem[] = Array.from({ length: 10 }, (_, i) => ({
    id: i + 1, code: 'AC-' + (i + 1), title: 'Revisión anual', schedule_id: 3, decision_id: i + 1,
    company_id: i + 1, company: 'Filial ' + (i + 1), service: 'Nómina', owner: 'Seguridad', owner_position_id: 6,
    status: i < 8 ? 'approved' : 'open', late: i === 9, period_from: '2026-01-01', period_until: '2026-01-31',
    original_due_on: '2026-02-01', due_on: '2026-02-01', can_submit: false, can_review: false, can_follow: false,
    can_assign: false, versions: [], events: [],
}))

it('conserva el avance autorizado de todo el lote aunque cada solicitud sea de una filial distinta', () => {
    const [pending] = requestBatches(requests, 'nomina', 'open')
    expect(pending).toMatchObject({ approved: 8, total: 10, visible: [requests[8], requests[9]] })
    const [one] = requestBatches(requests, 'filial 10', 'open')
    expect(one).toMatchObject({ approved: 8, total: 10, visible: [requests[9]] })
    expect(requestBatches(requests, 'filial 10', 'approved')).toEqual([])
})

it('calcula solo sobre la proyección autorizada y separa serie, período y cargo', () => {
    const allowed = [
        ...requests.slice(7), { ...requests[0], schedule_id: 4 },
        { ...requests[1], period_from: '2025-01-01' }, { ...requests[2], owner_position_id: 8 },
    ]
    expect(requestBatches(allowed, '', '')).toHaveLength(4)
    expect(requestBatches(allowed, '', 'late')).toMatchObject([{ approved: 1, total: 3, visible: [requests[9]] }])
})

it('sigue el orden visible entre lotes, respeta los extremos y descarta la selección excluida', () => {
    const second = { ...requests[0], schedule_id: 4, status: 'open' } as const
    const batches = requestBatches([requests[8], second, requests[3], requests[9]], '', 'open')
    const rows = batches.flatMap(batch => batch.visible)
    expect(reviewPosition(rows, 9)).toEqual({ item: requests[8], index: 0, previous: undefined, next: 10 })
    expect(reviewPosition(rows, 10)).toEqual({ item: requests[9], index: 1, previous: 9, next: 1 })
    expect(reviewPosition(rows, 1)).toEqual({ item: second, index: 2, previous: 10, next: undefined })
    expect(reviewPosition(rows, 4)).toBeUndefined()
    expect(reviewPosition(rows.filter(row => row.id !== 10), 10)).toBeUndefined()
})
