import { describe, expect, it } from 'vitest'
import { axis, difference, level, sameCell, validPoint } from '../../resources/js/Design/riskMatrix'

const residual = { likelihood: 3, impact: 5, scale: 5 }
describe('Matriz de riesgos', () => {
    it('ubica cada combinación y permite que coincidan varios marcadores', () => {
        const other = { likelihood: 5, impact: 3, scale: 5 }
        const points = [residual, other, { ...residual }, { ...residual, scale: 6 }, null]
        expect(points.filter(point => sameCell(residual, point))).toHaveLength(2)
        expect(validPoint({ ...residual, impact: 6 })).toBe(false)
        expect(validPoint({ ...residual, likelihood: 0 })).toBe(false)
        expect(validPoint({ ...residual, scale: 2.5 })).toBe(false)
    })
    it('no aplica los niveles ilustrativos a otras escalas ni compara escalas distintas', () => {
        const draft = { ...residual, likelihood: 2 }
        expect(level(residual)?.label).toBe('Alto')
        expect(level(draft)?.label).toBe('Medio')
        expect(level({ ...draft, scale: 10 })).toBeUndefined()
        expect(difference(residual, draft)).toContain('5 puntos menos')
        expect(difference(residual, { ...draft, scale: 10 })).toBeUndefined()
        expect(difference(residual, { ...draft, likelihood: 4, impact: 4 })).toContain('1 punto más')
    })
    it('en escalas mayores conserva las coordenadas exactas de cada referencia visible', () => {
        expect(axis(10, [])).toEqual([1, 2, 3, 4, 5, 6, 7, 8, 9, 10])
        const values = axis(100, [26, 31, 26, 85])
        expect(values).toEqual([...new Set(values)].sort((a, b) => a - b))
        expect(values).toEqual(expect.arrayContaining([1, 26, 31, 85, 100]))
        expect(values.length).toBeLessThanOrEqual(10)
    })
})
