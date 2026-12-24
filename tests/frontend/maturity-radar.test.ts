import { describe, expect, it } from 'vitest'
import { radarControls, radarSelection } from '../../resources/js/Pages/Compliance/Maturity/radarControls'

function observation(key: number, current: number, target: number, projected: number | null = null) {
    return { key, code: `A.5.${key}`, name: `Control ${key}`, current, target, projected }
}

describe('Controles del radar de madurez', () => {
    it('prioriza la brecha media real cuando el redondeo oculta la diferencia', () => {
        const controls = radarControls([
            ...[3, 4, 5, 6, 7].map(key => observation(key, 2, 4)),
            ...Array.from({ length: 8 }, (_, i) => observation(1, 2, i < 3 ? 3 : 2)),
            ...Array.from({ length: 13 }, (_, i) => observation(2, 2, i < 5 ? 3 : 2)),
        ])
        expect(controls.slice(-2).map(control => control.gap)).toEqual([0.38, 0.38])
        expect(radarSelection(controls, null).at(-1)?.key).toBe(2)
    })

    it('prioriza seis controles de entrada y admite selecciones entre cinco y diez', () => {
        const controls = radarControls([
            ...[10, 9, 8, 7, 6, 5, 4, 3, 2, 1].map(key => observation(key, 2, 4)),
            observation(9, 0, 5),
        ])
        expect(radarSelection(controls, null).map(control => control.key)).toEqual([9, 1, 2, 3, 4, 5])
        expect(radarSelection(controls, [10, 1, 7, 8, 6, 10, 99]).map(control => control.code)).toEqual(['A.5.10', 'A.5.1', 'A.5.7', 'A.5.8', 'A.5.6'])
        expect(radarSelection(controls, [99]).map(control => control.key)).toEqual([9, 1, 2, 3, 4, 5])
        expect(radarSelection(controls, [10, 9, 8, 7, 6, 5, 4, 3, 2, 1])).toHaveLength(10)
        expect(radarSelection(controls, [10, 8, 7, 6])).toHaveLength(6)
        expect(radarSelection(controls.slice(0, 4), [10])).toHaveLength(4)
    })

    it('conserva dos controles que comparten código cuando sus identificadores difieren', () => {
        expect(radarControls([observation(1, 1, 2), { ...observation(2, 1, 2), code: 'A.5.1' }])
            .map(control => control.key)).toEqual([1, 2])
    })

    it('promedia los alcances de cada control y usa solo las proyecciones registradas', () => {
        const controls = radarControls([observation(1, 0, 5, 0), observation(1, 2, 3), observation(2, 1, 2)])
        expect(controls[0]).toMatchObject({ key: 1, current: 1, target: 4, gap: 3, count: 2, projected: 0, projections: 1 })
        expect(controls[1]).toMatchObject({ key: 2, projected: null, projections: 0 })
    })
})
