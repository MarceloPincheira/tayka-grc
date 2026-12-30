import { describe, expect, it } from 'vitest'
import { filterTasks, groupTasks, period, shiftPeriod, type WorkItem } from '../../resources/js/Pages/Workspace/workCalendar'

describe('Calendario de Mi trabajo', () => {
    it('incluye el mes bisiesto completo y navega desde el último día sin saltarse febrero', () => {
        const february = shiftPeriod('2028-01-31', 'month', 1)
        const days = period(february, 'month')
        expect(days).toHaveLength(29)
        expect(days[0]).toBe('2028-02-01')
        expect(days.at(-1)).toBe('2028-02-29')
        expect(shiftPeriod(february, 'month', -1)).toBe('2028-01-01')
    })

    it('la semana comienza en lunes aunque el domingo sea de otro año', () => {
        const days = period('2027-01-03', 'week')
        expect(days).toHaveLength(7)
        expect(days[0]).toBe('2026-12-28')
        expect(days.at(-1)).toBe('2027-01-03')
        expect(shiftPeriod('2027-01-01', 'week', 1)).toBe('2027-01-08')
    })

    it('agrupa sin duplicar plazos y deja las aprobaciones sin fecha en la agenda', () => {
        const tasks: WorkItem[] = [
            { kind: 'action', title: 'Revisar', due_on: '2027-05-01', url: '/acciones?id=2' },
            { kind: 'read', title: 'Leer', due_on: '2027-05-01', url: '/evidencias?view=lecturas&reading_id=2' },
            { kind: 'approve', title: 'Aprobar', due_on: null, url: '/evidencias?view=documentos&version_id=5' },
        ]
        expect(groupTasks(tasks).get('2027-05-01')).toEqual(tasks.slice(0, 2))
        expect(groupTasks(tasks).get(null)).toEqual([tasks[2]])
    })
})

it('combina tipo y palabras sin acentos sin alterar la agenda ni perder las tareas sin plazo', () => {
    const items: WorkItem[] = [
        { kind: 'training', title: 'Inducción básica', due_on: '2027-05-01', url: '/capacitacion?id=2&scope=mine' },
        { kind: 'approve', title: 'Inducción de personal', due_on: null, url: '/evidencias?view=documentos&version_id=1' },
    ]
    expect(filterTasks(items, '  INDUCCION  ', 'training')).toEqual([items[0]])
    expect(filterTasks(items, 'personal', 'training')).toEqual([])
    expect(filterTasks(items, 'personal induccion', '')).toEqual([items[1]])
    expect(filterTasks(items, '', '')).toEqual(items)
})
