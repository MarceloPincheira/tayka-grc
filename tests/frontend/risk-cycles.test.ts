import { expect, it } from 'vitest'
import { distribution, riskGroups, type DashboardRisk } from '../../resources/js/Pages/Workspace/Dashboard/overview'

const point = {score: 9, likelihood: 3, impact: 3, date: '2026-05-01', scale: 5, maximum: 25}
const empty: DashboardRisk = {
    id: 1, name: 'Disponibilidad', method: 'simple', score: null, maximum: null, date: null, scale: null, likelihood: null, impact: null,
    pending: false, critical: null, inherent: null,
}
it('conserva la identidad y separa cada tipo de pendiente al cambiar de matriz', () => {
    const risks: DashboardRisk[] = [empty, {...empty, id: 2, inherent: point}, {...empty, ...point, id: 3, pending: true, inherent: point}]
    const inherent = distribution(risks, 'inherent')
    expect(inherent.missing).toBe(1)
    expect(inherent.withoutResidual).toBe(1)
    expect(inherent.pending).toBe(1)
    expect(riskGroups(inherent.points)[0]?.cells.get('3-3')?.map(r => r.id)).toEqual([2,3])
    const residual = distribution(risks, 'residual')
    expect(riskGroups(residual.points)[0]?.cells.get('3-3')?.map(r => r.id)).toEqual([3])
    expect(risks[1].score).toBeNull()
})

it('señala el residual sin inherente sin inventar coordenadas', () => {
    const risks = [{ ...empty, ...point }]
    const initial = distribution(risks, 'inherent')
    expect(initial.withoutInherent).toBe(1)
    expect(initial.missing).toBe(0)
    expect(initial.points).toHaveLength(0)
    expect(distribution(risks, 'residual').points).toHaveLength(1)
})
