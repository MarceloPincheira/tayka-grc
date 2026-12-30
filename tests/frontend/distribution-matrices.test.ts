import { expect, test } from 'vitest'
import { formatRisk } from '../../resources/js/Design/guidedRisk'
import { averageScore, riskScales, riskDistribution } from '../../resources/js/Pages/Risk/riskDistribution'

const score = (scale: number, likelihood: number, impact: number, score: number) => ({ scale, likelihood, impact, score })

test('promedia las centésimas de los puntajes registrados sin perder el punto medio', () => {
    const items = [64, 69.33].map(value => ({ point: score(4, 4, 4, value) }))
    expect(formatRisk(averageScore(items))).toBe('66,67')
    expect(averageScore(items)).toBe(66.67)
    expect(averageScore(items.reverse())).toBe(66.67)
    expect(averageScore([{ point: score(4, 4, 4, 69.33) }])).toBe(69.33)
})

test('la escala elegida conserva su cuadrícula completa y agrupa las fases por separado', () => {
    const records = [
        { id: 1, method: 'process' as const, inherent: score(5, 4, 4, 16), residual: score(5, 4, 4, 9.6) },
        { id: 2, method: 'process' as const, inherent: score(5, 5, 4, 20), residual: score(5, 4, 4, 12.8) },
        { id: 3, method: 'asset' as const, inherent: score(4, 1, 1, 4) },
        { id: 4, method: 'process' as const, inherent: score(5, 4, 4, 16) },
        { id: 5, method: 'simple' as const, inherent: score(6, 5, 5, 25), residual: score(5, 4, 4, 16) },
    ]
    expect(riskScales(records).map(item => item.key)).toEqual(['process-5', 'asset-4', 'simple-5', 'simple-6'])
    const result = riskDistribution(records, { method: 'process', scale: 5 })
    expect(result.columns).toEqual([1, 2, 3, 4, 5])
    expect(result.rows).toEqual([5, 4, 3, 2, 1])
    expect(result.inherent.count).toBe(3)
    expect(result.residual.count).toBe(2)
    expect(result.inherent.cells.get('4-4')?.map(item => item.record.id)).toEqual([1, 4])
    expect(result.residual.cells.get('4-4')?.map(item => item.point.score)).toEqual([9.6, 12.8])
    const none = riskDistribution([], { method: 'process', scale: 5 })
    expect(none.columns).toEqual(result.columns)
    expect(none.rows).toEqual(result.rows)
    expect(none.residual.count).toBe(0)
})

test('hasta diez niveles conserva los cruces vacíos y en escalas mayores usa los ejes ocupados de ambas fases', () => {
    const full = riskDistribution([], { method: 'simple', scale: 10 })
    expect(full.rows).toHaveLength(10)
    expect(full.columns).toHaveLength(10)

    const records = [
        { inherent: score(100, 3, 93, 279), residual: score(100, 2, 54, 108) },
        { inherent: score(100, 100, 93, 9300), residual: score(100, 2, 54, 108) },
        { inherent: score(100, 0, 5, 0), residual: score(5, 4, 4, 16) },
    ]
    const result = riskDistribution(records, { method: 'simple', scale: 100 })
    expect(result.rows).toEqual([100, 3, 2])
    expect(result.columns).toEqual([54, 93])
    expect(result.inherent.count).toBe(2)
    expect(result.residual.cells.get('2-54')).toHaveLength(2)
    const none = riskDistribution([], { method: 'simple', scale: 100 })
    expect(none.rows).toEqual([])
    expect(none.columns).toEqual([])
})
