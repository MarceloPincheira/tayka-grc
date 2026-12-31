import { describe, expect, it } from 'vitest'
import { riskBand, riskBands, riskBaseBand, riskBaseBands } from '../../resources/js/Design/guidedRisk'
import { levels } from '../../resources/js/Design/riskMatrix'

describe('Marcas visibles de las bandas de riesgo', () => {
    it('cada nivel tiene una marca única y reconocible en su leyenda', () => {
        for (const bands of [levels, riskBands.asset, riskBands.process, riskBaseBands('asset', 4)]) {
            const marks = bands.map(band => band.mark)
            expect(marks).toEqual(bands.map(band => band.label[0]))
            expect(new Set(marks).size).toBe(bands.length)
        }
    })

    it('distingue la base de la matriz del puntaje evaluado y respeta las escalas sin bandas', () => {
        expect(riskBaseBand('asset', 4, 4, 4)?.mark).toBe('C')
        expect(riskBand('asset', 16).mark).toBe('M')
        expect(riskBaseBand('process', 5, 5, 5)?.mark).toBe('E')
        expect(riskBaseBand('simple', 6, 5, 5)).toBeUndefined()
    })
})
