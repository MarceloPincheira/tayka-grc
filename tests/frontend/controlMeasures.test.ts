import { describe, expect, it } from 'vitest'
import {
    availableForTest, executionWindow, linkOptions, measureActions, measuresForControl, nextReview, resultLabel,
    stepsFromText, type ControlMeasure, type MeasureRun,
} from '../../resources/js/Pages/Compliance/Measures/controlMeasures'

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

describe('Medidas en la ficha del control', () => {
    const run = (id: number, performed_on: string): MeasureRun => ({
        id, performed_on, author: 'Responsable', notes: '', results: ['fail'], version_id: null, approved: true,
        reviewer: 'Revisión', reviewed_on: '2026-06-20', can_review: false, comment: '',
    })
    const measure: ControlMeasure = {
        id: 7, name: 'Revisión de registros', owner: 'Operaciones', owner_position_id: null,
        editable: false, procedure: 'Verificar muestras', steps: ['Revisar'], interval_days: 15,
        first_due_on: '2026-06-01',
        applications: [
            { decision_id: 1, next_due_on: '2026-07-01', linked_on: null, runs: [run(5, '2026-06-16')] },
            { decision_id: 2, next_due_on: '2026-06-29', linked_on: null,
                runs: [run(4, '2026-06-03'), run(2, '2026-06-14'), run(3, '2026-06-14')] },
            { decision_id: 3, next_due_on: '2026-06-20', linked_on: '2026-06-20', runs: [] },
        ],
    }
    const cell = { applicable: true, editable: true, period_from: '2026-06-01', period_until: '2026-06-30' }
    const context = { today: '2026-06-20', filters: {}, manage: true }

    it('muestra la última ejecución por fecha e identificador del alcance y conserva su propio vencimiento', () => {
        const [entry] = measuresForControl([measure], 2)
        expect(entry.latest?.id).toBe(3)
        expect(entry.application.next_due_on).toBe('2026-06-29')
        expect(entry.latest?.approved).toBe(true)
        expect(resultLabel(entry.latest!.results)).toBe('No conforme')
        expect(measure.applications[1].runs.map(item => item.id)).toEqual([4, 2, 3])
        expect(measuresForControl([measure], 3)[0].latest).toBeUndefined()
        expect(measuresForControl([measure], 4)).toEqual([])
    })

    it('solo ofrece medidas del catálogo autorizado que aún no se aplican en el destino', () => {
        const options = [{ id: 7 }, { id: 9 }]
        expect(linkOptions(options, [measure], 2)).toEqual([{ id: 9 }])
        expect(linkOptions(options, [measure], 4)).toEqual(options)
        expect(linkOptions([], [measure], 4)).toEqual([])
    })

    it('separa la gestión de la ejecución y deja los alcances históricos o excluidos en consulta', () => {
        expect(measureActions(cell, context)).toEqual({ manage: true, execute: true })
        expect(measureActions(cell, { ...context, manage: false })).toEqual({ manage: false, execute: true })
        const readOnly = { manage: false, execute: false }
        expect(measureActions({ ...cell, editable: false }, { ...context, manage: false })).toEqual(readOnly)
        expect(measureActions({ ...cell, applicable: false }, context)).toEqual(readOnly)
        expect(measureActions(cell, { ...context, filters: { date: '2026-06-15' } })).toEqual(readOnly)
        expect(measureActions({ ...cell, period_until: '2026-06-19' }, context)).toEqual(readOnly)
    })

    it('admite respaldos para una ejecución anterior a hoy solo si cubre una fecha desde la vinculación y el inicio del período', () => {
        const file = { available_today: true, period_from: '2026-06-05', period_until: '2026-06-10' }
        const scope = { ...cell, documents: [file] }
        expect(executionWindow(scope, context.today, null)).toEqual({ from: cell.period_from, available: true })
        expect(executionWindow(scope, context.today, '2026-06-10')).toEqual({ from: '2026-06-10', available: true })
        expect(executionWindow(scope, context.today, '2026-06-11').available).toBe(false)
        expect(executionWindow(scope, '2026-06-02', null).available).toBe(false)
        expect(executionWindow({ ...scope, documents: [{ ...file, available_today: false }] }, context.today, null).available).toBe(false)
    })
})
