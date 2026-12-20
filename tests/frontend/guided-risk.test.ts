import { describe, expect, it } from 'vitest'
import {
    calculateRisk, controlFactor, formatRisk, guidedDifference, guidedRows, matchesReference, riskBand,
    type RiskFactors,
} from '../../resources/js/Design/guidedRisk'

const asset = { confidentiality: 5, integrity: 4, availability: 2, threat: 4, vulnerability: 2 }
const process = { exposure: 1, frequent: 1, participation: 1, incidents: 0, severity: 5 }
const controls = (value: number) => ({
    application: value, monitoring: value, responsibility: value, prevention: value, documentation: value,
})

describe('Evaluación guiada por activo', () => {
    it('calcula con la media CID completa y conserva una copia de los factores', () => {
        const factors = { ...asset }
        const point = calculateRisk('asset', factors)
        factors.threat = 1
        expect(point).toEqual({ likelihood: 4, impact: 2, scale: 4, score: 29.33, factors: asset })
        expect(formatRisk(point!.score)).toBe('29,33')
        expect(calculateRisk('asset', { ...asset, integrity: 5, availability: 5, vulnerability: 4 })?.score).toBe(80)
    })

    it('requiere dimensiones CID de 1 a 5 y ejes de 1 a 4, todos enteros', () => {
        for (const invalid of [{ confidentiality: undefined }, { integrity: 6 }, { availability: 0 },
            { threat: 4.1 }, { vulnerability: 5 }, { threat: NaN }]) {
            expect(calculateRisk('asset', { ...asset, ...invalid })).toBeUndefined()
        }
    })

    it('incluye el último puntaje de cada banda antes de pasar a la siguiente', () => {
        expect([1, 4, 4.01, 18, 18.01, 48, 48.01, 80].map(x => riskBand('asset', x).label))
            .toEqual(['Bajo', 'Bajo', 'Medio', 'Medio', 'Alto', 'Alto', 'Crítico', 'Crítico'])
    })
})

describe('Evaluación guiada por proceso', () => {
    it('suma uno al recuento de respuestas afirmativas, incluso cuando todas son negativas', () => {
        expect(calculateRisk('process', process)).toEqual({ likelihood: 4, impact: 5, scale: 5, score: 20, factors: process })
        expect(calculateRisk('process', { ...process, exposure: 0, frequent: 0, participation: 0, severity: 1 })?.score).toBe(1)
        expect(calculateRisk('process', { ...process, incidents: 1, control_type: 'none' })?.score).toBe(25)
    })

    it('aplica cada factor al inherente de referencia sin desplazar sus coordenadas', () => {
        expect(controlFactor({})).toEqual({ factor: 1 })
        expect(controlFactor({ control_type: 'none' })).toEqual({ factor: 1 })
        for (const [index, grade] of [1, 2, 3, 4, 5].entries()) {
            const base = { ...process, ...controls(grade) }
            expect(calculateRisk('process', { ...base, control_type: 'specific' }))
                .toMatchObject({ likelihood: 4, impact: 5, score: [20, 16, 12, 8, 4][index] })
            expect(calculateRisk('process', { ...base, control_type: 'general' }))
                .toMatchObject({ likelihood: 4, impact: 5, score: [20, 19, 18, 17, 16][index] })
        }
    })

    it('redondea la media del conjunto al grado más cercano y evita residuos decimales', () => {
        const factors: RiskFactors = { ...process, ...controls(3), control_type: 'general', application: 5 }
        expect(controlFactor(factors)).toEqual({ grade: 3, factor: 0.9 })
        expect(controlFactor({ ...factors, monitoring: 4 })).toEqual({ grade: 4, factor: 0.85 })
        expect(calculateRisk('process', { ...factors, monitoring: 4, severity: 3, frequent: 0 })?.score).toBe(7.65)
    })

    it('no interpreta respuestas vacías como negativas ni controles incompletos como protección', () => {
        const factors: RiskFactors = { ...process, ...controls(4), control_type: 'specific' }
        for (const invalid of [{ exposure: undefined }, { frequent: 2 }, { incidents: 0.5 }, { participation: -1 },
            { severity: 6 }, { severity: 0 }, { documentation: undefined }, { application: 1.5 }, { prevention: 0 },
            { monitoring: 6 }, { responsibility: NaN }]) {
            expect(calculateRisk('process', { ...factors, ...invalid })).toBeUndefined()
        }
    })

    it('asigna los límites compartidos a la banda superior', () => {
        expect([0, 2.99, 3, 4.99, 5, 9.99, 10, 14.99, 15, 25].map(x => riskBand('process', x).label))
            .toEqual(['Bajo', 'Bajo', 'Moderado', 'Moderado', 'Alto', 'Alto', 'Crítico', 'Crítico', 'Extremo', 'Extremo'])
    })
})

describe('Matriz de cada fase', () => {
    it('muestra los ejes del activo sin inventar la media CID y luego puntúa las 16 combinaciones', () => {
        const empty = guidedRows('asset')
        expect(empty.map(row => row.likelihood)).toEqual([4, 3, 2, 1])
        expect(empty[0].cells.map(cell => cell.impact)).toEqual([1, 2, 3, 4])
        expect(empty.flatMap(row => row.cells).every(cell => cell.score === undefined)).toBe(true)
        const rows = guidedRows('asset', calculateRisk('asset', asset))
        expect(rows.flatMap(row => row.cells)).toHaveLength(16)
        expect(rows[0].cells.map(cell => cell.score)).toEqual([14.67, 29.33, 44, 58.67])
    })

    it('ajusta las 25 celdas según la protección de la fase y evita superponer otros puntajes', () => {
        const base = calculateRisk('process', process)!
        const residual = calculateRisk('process', { ...process, ...controls(4), control_type: 'specific' })!
        const rows = guidedRows('process', residual)
        expect(rows.flatMap(row => row.cells)).toHaveLength(25)
        expect(rows[0].cells.map(cell => cell.score)).toEqual([2, 4, 6, 8, 10])
        const cell = rows[1].cells[4]
        expect(matchesReference(cell, residual, residual)).toBe(true)
        expect(matchesReference(cell, residual, base)).toBe(false)
        expect(matchesReference(rows[0].cells[3], residual, residual)).toBe(false)
    })

    it('comparte la cuadrícula por referencia, incluso si dos bases distintas dan el mismo resultado', () => {
        const base = { ...calculateRisk('asset', asset)!, id: 15 }
        const residual = { ...calculateRisk('asset', { ...asset, threat: 2 })!, baseline_id: 15 }
        const cell = guidedRows('asset', base)[2].cells[1]
        expect(matchesReference(cell, base, residual)).toBe(true)
        expect(matchesReference(cell, base, { ...residual, baseline_id: 17 })).toBe(false)
        expect(matchesReference(cell, base, null)).toBe(false)
    })

    it('compara la proyección en centésimas, solo con la misma base', () => {
        const residual = { ...calculateRisk('asset', asset)!, baseline_id: 5 }
        const projected = { ...calculateRisk('asset', { ...asset, threat: 2 })!, baseline_id: 5 }
        expect(guidedDifference(residual, projected)).toBe('14,66 puntos menos que el residual actual.')
        expect(guidedDifference(residual, { ...projected, baseline_id: 8 })).toBeUndefined()
        expect(guidedDifference(residual, calculateRisk('process', process)!)).toBeUndefined()
        expect(guidedDifference(residual, calculateRisk('asset', { ...asset, availability: 4 })!)).toBeUndefined()
        expect(guidedDifference(residual, residual)).toBe('Coincide con el residual actual.')
    })
})
