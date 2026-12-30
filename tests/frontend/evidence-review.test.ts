import { expect, it } from 'vitest'
import { requestAction, requestBatches, requestOwner, requestScopes, reviewPosition, useRequestOrder } from '../../resources/js/Pages/Compliance/Evidence/requestBatches'
import type { EvidenceItem } from '../../resources/js/Pages/Compliance/types'

const requests: EvidenceItem[] = Array.from({ length: 10 }, (_, i) => ({
    id: i + 1, code: 'AC-' + (i + 1), title: 'Revisión anual', schedule_id: 3, decision_id: i + 1,
    company_id: i + 1, company: 'Filial ' + (i + 1), service: 'Nómina', owner: 'Seguridad', owner_position_id: 6,
    status: i < 8 ? 'approved' : 'open', late: i === 9, period_from: '2026-01-01', period_until: '2026-01-31',
    original_due_on: '2026-02-01', due_on: '2026-02-01', can_submit: false, can_review: false, can_follow: false,
    can_assign: false, versions: [], events: [], control_url: null, control_name: null, is_mine: false,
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

const today = '2026-01-31'
const pending = { ...requests[8], is_mine: true, control_name: 'Gestión de accesos', can_submit: true }
function withFile(status: 'approved' | 'review', until: string, damaged_at: string | null = null) {
    const version = { status, valid_until: until, damaged_at } as EvidenceItem['versions'][number]
    return { ...pending, status, can_review: true, versions: [version] }
}

it('ordena los lotes y sus solicitudes siguiendo el mismo recorrido de revisión', () => {
    const approved = { ...withFile('approved', '2026-03-30'), id: 2, code: 'AC-2', due_on: '2025-12-31' }
    const other = { ...requests[0], schedule_id: 4, due_on: '2026-02-15' }
    const groups = requestBatches([requests[9], approved, other], '', '', {}, today)
    const order = useRequestOrder(() => groups)
    const rows = () => order.rows.value.flatMap(group => group.visible)
    expect(rows()).toEqual([requests[9], approved, other])
    order.toggle('date')
    expect(rows()).toEqual([requests[9], approved, other])
    order.toggle('date')
    expect(rows()).toEqual([approved, requests[9], other])
    expect(reviewPosition(rows(), 10)).toMatchObject({ previous: 2, next: 1 })
    order.toggle('control')
    expect(rows()).toEqual([other, approved, requests[9]])
    expect(order.rows.value[1]).toMatchObject({ approved: 1, total: 2 })
    expect(groups[0].visible).toEqual([requests[9], approved])
})

it('combina empresa, control, cargo, período cubierto y plazo y mantiene las aprobaciones del lote', () => {
    const cohort = [...requests.slice(0, 8), pending, requests[9]]
    const filters = { company: 9, control: 'AC-9', owner: '6', from: '2026-01-31', until: '2026-02-07',
        dueFrom: '2026-02-01', dueUntil: '2026-02-01' }
    expect(requestBatches(cohort, 'gestion de accesos', 'open', filters, today))
        .toMatchObject([{ total: 10, approved: 8, visible: [pending] }])
    for (const excluded of [
        { company: 10 }, { control: 'AC-10' }, { owner: '7' }, { from: '2026-02-01' },
        { until: '2025-12-31' }, { dueFrom: '2026-02-02' }, { dueUntil: '2026-01-31' },
    ]) expect(requestBatches(cohort, '', 'open', { ...filters, ...excluded }, today)).toEqual([])
})

it('ordena por atraso y fecha sin dividir un lote ni confundir el plazo con la vigencia del respaldo', () => {
    const late = { ...requests[9], due_on: '2026-01-28' }
    const soon = { ...pending, schedule_id: 6, due_on: '2026-02-07' }
    const future = { ...pending, schedule_id: 5, due_on: '2026-02-08' }
    const approved = { ...withFile('approved', '2026-02-01'), schedule_id: 7, due_on: '2026-01-01' }
    const items = [future, approved, pending, soon, late]
    const ordered = requestBatches(items, '', '', {}, today)
    expect(ordered.map(group => group.visible)).toEqual([[late, pending], [soon], [future], [approved]])
    expect(requestBatches(items, '', 'upcoming', {}, today).flatMap(group => group.visible)).toEqual([pending, soon])
    expect(requestBatches(items, '', 'late', {}, today).flatMap(group => group.visible)).toEqual([late])
    expect(items[0]).toBe(future)
})

it('limita el vencimiento a respaldos aprobados, visibles e íntegros con vigencia hasta treinta días inclusive', () => {
    const now = withFile('approved', today)
    const boundary = withFile('approved', '2026-03-02')
    const expired = withFile('approved', '2026-01-30')
    const items = [boundary, expired, withFile('review', today), withFile('approved', '2026-03-03'),
        withFile('approved', today, today), requests[0], now]
    expect(requestBatches(items, '', 'expiring', {}, today).flatMap(group => group.visible)).toEqual([now, boundary])
})

it('solo sugiere tareas permitidas y distingue la titularidad directa del permiso de adjuntar', () => {
    expect(requestAction(pending)).toBe('Adjuntar evidencia')
    expect(requestAction({ ...pending, status: 'observed' })).toBe('Adjuntar corrección')
    expect(requestAction(withFile('review', today))).toBe('Revisar evidencia')
    for (const row of [requests[8], withFile('approved', today), withFile('review', today, today),
        { ...withFile('review', today), can_review: false }, { ...pending, status: 'review', can_review: true } as EvidenceItem]) {
        expect(requestAction(row)).toBe('Ver detalle')
    }
    expect(requestOwner(pending)).toBe('Seguridad')
    const direct = { ...pending, owner_position_id: null, owner: 'Cargo pendiente' }
    expect(requestOwner(direct)).toBe('Asignada a ti')
    expect(requestOwner({ ...direct, is_mine: false })).not.toBe('Asignada a ti')
})

it('diferencia las que puedo revisar de todas las que esperan revisión', () => {
    const review = withFile('review', today)
    const rows = [
        review, { ...review, can_review: false }, withFile('review', today, today),
        { ...review, versions: withFile('approved', today).versions },
    ]
    expect(requestBatches(rows, '', 'review', {}, today)[0].visible).toHaveLength(4)
    expect(requestBatches(rows, '', 'toReview', {}, today)[0].visible).toEqual([review])
})

it('fija solo el alcance de origen en la ficha y conserva la selección libre en Seguimiento', () => {
    const decisions = requests.slice(0, 2).map(item => ({
        id: item.decision_id, label: item.code, control_label: item.code, scope_label: item.service, company_id: item.company_id, control_id: item.id,
        scope_id: item.id, period_from: item.period_from, period_until: item.period_until,
    }))
    expect(requestScopes(decisions, 2, true)).toMatchObject([{ id: 2, required: true }, { id: 1, required: false }])
    expect(requestScopes(decisions, 2)).toMatchObject([{ id: 2, required: false }, { id: 1, required: false }])
    expect(requestScopes(decisions, 3, true)).toEqual([])
    expect(decisions[0].id).toBe(1)
})

it('muestra el alcance y el período solo cuando hacen falta para distinguir opciones', () => {
    const decisions = requests.slice(0, 4).map((item, index) => ({
        id: index + 1, label: item.code, control_label: index === 0 ? 'A.5.1 · Políticas' : 'A.5.2 · Funciones',
        scope_label: index === 3 ? 'Filial Sur · Nómina' : 'Filial Norte · Nómina',
        company_id: item.company_id, control_id: index === 0 ? 1 : 2,
        scope_id: index + 1, period_from: item.period_from, period_until: item.period_until,
    }))
    expect(decisions).toHaveLength(4)
    expect(requestScopes(decisions)).toMatchObject([
        { scopeDetail: '', showPeriod: false },
        { scopeDetail: 'Filial Norte · Nómina', showPeriod: true },
        { scopeDetail: 'Filial Norte · Nómina', showPeriod: true },
        { scopeDetail: 'Filial Sur · Nómina', showPeriod: false },
    ])
})
