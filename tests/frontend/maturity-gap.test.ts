import { describe, expect, it } from 'vitest'
import { analyzeGaps, maturityTheme, classifyGap, maturityRange, evaluationCount } from '../../resources/js/Pages/Compliance/Maturity/maturityGap'

function observation(current: number, target: number, projected: number | null, theme = 'Organizativos') {
    return { current, target, projected, theme, gap: target - current }
}

describe('Brecha de madurez por decisión y tema', () => {
    it('representa los extremos como evaluaciones y los rangos con sus límites numéricos', () => {
        const sample = [observation(5, 4, null), observation(4, 3, null), observation(1, 4, 0)]
        const { minimum, maximum } = analyzeGaps(sample)
        expect(evaluationCount(minimum!.count)).toBe('2 evaluaciones')
        expect(evaluationCount(maximum!.count)).toBe('1 evaluación')
        expect(maturityRange(sample.map(item => item.gap))).toEqual([-1, 3])
        expect(maturityRange([0])).toEqual([0, 0])
        expect(maturityRange([])).toBeNull()
    })
    it('compara contra la meta final, pondera por decisión y omite proyecciones ausentes', () => {
        const sample = [
            observation(0, 4, 1), observation(2, 4, null), observation(1, 5, 3, 'Tecnológicos'),
        ]
        const { total, themes, minimum, maximum } = analyzeGaps(sample)
        expect(total).toEqual({ count: 3, current: 1, projected: 2, projections: 2, target: 4.33, gap: 3.33 })
        expect(themes[0]).toMatchObject({ theme: 'Organizativos', count: 2, projected: 1, current: 1, gap: 3 })
        expect(themes[1]).toMatchObject({ theme: 'Tecnológicos', count: 1, gap: 4 })
        expect(maximum).toEqual({ gap: 4, count: 2 })
        expect(minimum).toEqual({ gap: 2, count: 1 })
        const analysis = analyzeGaps(sample)
        expect(sample.map(item => classifyGap(item.gap, analysis))).toEqual(['Mayor brecha', 'Menor brecha', 'Mayor brecha'])
    })
    it('no inventa proyecciones ni extremos en una muestra vacía', () => {
        const none = analyzeGaps([])
        expect(none.total).toEqual({ count: 0, current: null, target: null, projected: null, projections: 0, gap: null })
        expect(none.minimum).toBeNull()
        expect(none.maximum).toBeNull()
        expect(none.themes).toEqual([])
        expect(analyzeGaps([observation(2, 4, null)]).total.projected).toBeNull()
    })
    it('distingue el cero, metas superadas, empates y valores intermedios', () => {
        const sample = [observation(4, 3, 0), observation(2, 2, null), observation(1, 2, null), observation(1, 4, 2)]
        const analysis = analyzeGaps(sample)
        expect(analysis.total.projected).toBe(1)
        expect(analysis.minimum).toEqual({ gap: -1, count: 1 })
        expect(classifyGap(0, analysis)).toBe('Meta alcanzada')
        expect(classifyGap(-1, analysis)).toBe('Meta superada')
        expect(classifyGap(1, analysis)).toBe('Intermedia')
        expect(classifyGap(2, analyzeGaps([observation(0, 2, 1), observation(1, 3, 2)]))).toBe('Brecha uniforme')
    })
    it('separa las familias del Anexo A de las cláusulas y otros marcos', () => {
        expect(['A.5.1', '6.2', 'A.7.11', 'A.8.1'].map(code => maturityTheme({ framework: 'annex', code })))
            .toEqual(['Organizativos', 'Personas', 'Físicos', 'Tecnológicos'])
        expect(maturityTheme({ framework: 'requirement', code: '5.1' })).toBe('Requisitos ISO 27001')
        expect(maturityTheme({ framework: 'cis', code: '8.2' })).toBe('CIS Controls')
        expect(maturityTheme({ framework: 'annex', code: 'PR-1' })).toBe('Otros del Anexo A')
    })
})

it('agrupa las evaluaciones por control conservando los resultados y su orden', async () => {
    const { groupMaturity } = await import('../../resources/js/Pages/Compliance/Maturity/maturityGap')
    const a = { cell: { control_id: 1 }, current: 2 }
    const b = { cell: { control_id: 2 }, current: 4 }
    const c = { cell: { control_id: 1 }, current: 3 }
    expect(groupMaturity([a, b, c])).toEqual([[a, c], [b]])
})

it('mantiene ocho evaluaciones de un mismo control en un único grupo', async () => {
    const { groupMaturity } = await import('../../resources/js/Pages/Compliance/Maturity/maturityGap')
    const points = Array.from({ length: 8 }, (_, index) => ({ cell: { control_id: 12, company_id: index + 1 }, current: index % 5 }))
    const groups = groupMaturity(points)
    expect(groups).toHaveLength(1)
    expect(groups[0]).toEqual(points)
})
