import { describe, expect, it } from 'vitest'
import { stepsFromText, resultLabel, nextReview, availableForTest } from '../../resources/js/Pages/Compliance/Measures/controlMeasures'

describe('Pruebas de medidas', () => {
    it('mantiene el orden de los pasos no vacíos', () => {
        expect(stepsFromText('  Revisar\r\n\n Comparar \n Revisar ')).toEqual(['Revisar', 'Comparar', 'Revisar'])
    })
    it('una aprobación de registro no cambia el resultado técnico', () => {
        expect(resultLabel(['pass', 'fail'])).toBe('No conforme')
        expect(resultLabel(['pass', 'pass'])).toBe('Conforme')
        expect(resultLabel([])).toBe('Sin evaluar')
    })
    it('prioriza el vencimiento más próximo entre las aplicaciones visibles', () => {
        expect(nextReview([{next_due_on:'2026-06-20'}, {next_due_on:'2026-06-01'}])).toBe('2026-06-01')
    })
    it('filtra respaldos vencidos o que no cubren la ejecución', () => {
        const file = { available_today: true, period_from: '2026-06-01', period_until: '2026-06-05' }
        expect(availableForTest(file, '2026-06-01')).toBe(true)
        expect(availableForTest(file, '2026-06-05')).toBe(true)
        expect(availableForTest(file, '2026-06-06')).toBe(false)
        expect(availableForTest({ ...file, available_today: false }, '2026-06-05')).toBe(false)
    })
})
