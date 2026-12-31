import { describe, expect, it } from 'vitest'
import { cellTarget, groupControlTargets, targetState, toggleTargets } from '../../resources/js/Pages/Compliance/Shared/controlTargets'

describe('Destinos de controles en evidencias, medidas y madurez', () => {
    const base = { id: 1, control_id: 14, company_id: 3, code: 'A.7', name: 'Prueba', company: 'Filial Uno',
        service: 'Nómina', period_from: '2026-01-01', period_until: '2026-12-31' }
    const cells = [base, { ...base, id: 2, company_id: 4, company: 'Filial Dos' },
        { ...base, id: 3, period_from: '2027-01-01', period_until: '2027-12-31' },
        { ...base, id: 4, service: 'Archivo' }, { ...base, id: 5, control_id: 15 }]
    const targets = cells.map(cell => cellTarget(cell))
    const group = targets.slice(0, 4)

    it('agrupa por identidad y conserva servicios y períodos de cada empresa', () => {
        const choices = groupControlTargets(targets)
        expect(choices.map(item => item.id)).toEqual([14, 15])
        expect(choices[0].label).toBe('A.7 · Prueba')
        expect(choices[0].companies.map(item => item.targets.map(row => row.id))).toEqual([[1, 3, 4], [2]])
        expect(choices[0].companies[0].targets[1].period_from).toBe('2027-01-01')
    })

    it('selecciona todos los destinos del control y permite excluir una empresa o un servicio', () => {
        const all = toggleTargets([5], group, true)
        expect(all).toEqual([5, 1, 2, 3, 4])
        const one = toggleTargets(all, groupControlTargets(group)[0].companies[0].targets, false)
        expect(one).toEqual([5, 2])
        expect(targetState(new Set(one), group)).toMatchObject({ checked: false, partial: true })
        expect(toggleTargets(all, [group[0]], false)).toEqual([5, 2, 3, 4])
    })

    it('el filtro acota el cambio en bloque sin alterar las selecciones ocultas', () => {
        const filtered = groupControlTargets(targets, 'nomina')
        expect(toggleTargets([4, 5], filtered[0].targets, true)).toEqual([4, 5, 1, 2, 3])
        expect(groupControlTargets(targets, 'Filial Dos')[0].targets.map(row => row.id)).toEqual([2])
        expect(groupControlTargets(targets, 'inexistente')).toEqual([])
    })

    it('respeta el origen individual y los vínculos fijos de una medida al editar', () => {
        const fixed = group.map(item => ({ ...item, required: true }))
        expect(targetState(new Set([1, 2, 3, 4]), fixed).disabled).toBe(true)
        expect(toggleTargets([1, 2, 3, 4], fixed, false)).toEqual([1, 2, 3, 4])
        const origin = [fixed[0], ...group.slice(1)]
        expect(targetState(new Set([1]), origin)).toMatchObject({ checked: false, partial: true, disabled: false })
        expect(toggleTargets([1, 2, 3], origin, false)).toEqual([1])
    })

    it('impide superar el máximo sin seleccionar solo parte de una empresa', () => {
        expect(targetState(new Set([5]), group, 4)).toMatchObject({ disabled: true, exceeds: true })
        expect(toggleTargets([5], group, true, 4)).toEqual([5])
        expect(toggleTargets([1], group, true, 4)).toEqual([1, 2, 3, 4])
        expect(toggleTargets([1, 2, 3, 4], group, false, 4)).toEqual([])
    })
})
