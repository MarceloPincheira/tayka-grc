import { it, expect } from 'vitest'
import { audience, parseQuiz } from '../../resources/js/Pages/Extension/shared/training'

it('aplica la unión de áreas y cargos dentro de una sola empresa, sin duplicar personas', () => {
    const first = { person_id: 1, name: 'Ejemplo', company_id: 1, area_id: 1, position_id: 1, position: 'Cargo A' }
    const roster = [
        first, first, { ...first, position_id: 2, position: 'Cargo B' },
        { ...first, person_id: 2, company_id: 2 }, { ...first, person_id: 3, area_id: 2 },
    ]
    expect(audience(roster, 1, [], [])).toHaveLength(2)
    expect(audience(roster, 1, [1], [2])).toEqual([{ id: 1, name: 'Ejemplo', positions: ['Cargo A', 'Cargo B'] }])
    expect(audience(roster, 1, [], [1])).toHaveLength(2)
    expect(audience(roster, 0, [], [])).toHaveLength(0)
})

it('importa solo preguntas editables y rechaza el borrador incompleto o ambiguo', () => {
    const q = { prompt: '¿Qué canal usas?', options: ['Abierto', 'Interno'], correct: 1 }
    expect(parseQuiz(JSON.stringify([{ ...q, user_id: 7 }]))).toEqual([q])
    for (const invalid of [[], null, [null], [1], [{ ...q, correct: 2 }], [{ ...q, options: ['A',' a '] }], Array(11).fill(q)]) {
        expect(parseQuiz(JSON.stringify(invalid))).toBeNull()
    }
    expect(parseQuiz('texto')).toBeNull()
})
