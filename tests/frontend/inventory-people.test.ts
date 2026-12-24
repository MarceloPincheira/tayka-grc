import { describe, expect, it } from 'vitest'
import { assignmentDraft, rosterLabels, searchRoster } from '../../resources/js/Pages/Identity/Organization/organization'
import { filterPeople } from '../../resources/js/Pages/Workspace/Inventory/people'

describe('Nómina y activos de personas', () => {
    const companies = [{ id: 1, name: 'Filial Ámbar' }, { id: 2, name: 'Filial Nieve' }]
    const people = [
        { person_id: 9, name: 'Perfil de prueba', company_id: 1, positions: ['Gestión', 'Análisis'] },
        { person_id: 9, name: 'Perfil de prueba', company_id: 2, positions: ['Revisión'] },
    ]
    it('selecciona la ficha al asignar sin presuponer en qué empresa ejerce', () => {
        expect(assignmentDraft(undefined, 9)).toMatchObject({ person_id: 9, company_id: null })
        expect(assignmentDraft().person_id).toBeNull()
    })

    it('permite buscar por cargo y empresa solo cuando se conocen las asignaciones', () => {
        const held = new Map([[9, [{ company_id: 1, position_id: 5 }]]])
        const labels = rosterLabels(held, companies, [{ id: 5, name: 'Análisis' }])
        expect(labels.get(9)).toEqual(['Análisis · Filial Ámbar'])
        const profiles = [{ id: 9, name: 'Perfil de prueba' }, { id: 2, name: 'Otra ficha' }]
        expect(searchRoster(profiles, '  ANALISIS ', labels)).toEqual([profiles[0]])
        expect(searchRoster(profiles, 'ambar', labels)).toEqual([profiles[0]])
        expect(searchRoster(profiles, 'Otra ficha', labels)).toEqual([profiles[1]])
        expect(searchRoster(profiles, 'análisis', rosterLabels(undefined, companies))).toEqual([])
    })

    it('combina el filtro de empresa y el texto sin mezclar cargos de otra empresa', () => {
        const names = new Map(companies.map(company => [company.id, company.name]))
        expect(filterPeople(people, '', 'PERFIL', names)).toEqual(people)
        expect(filterPeople(people, '', 'persona', names)).toEqual(people)
        expect(filterPeople(people, '', 'filial nieve', names)).toEqual([people[1]])
        expect(filterPeople(people, '1', 'revision', names)).toEqual([])
        expect(filterPeople(people, '1', 'analisis', names)).toEqual([people[0]])
        expect(filterPeople(people, '2', '   ', names)).toEqual([people[1]])
    })
})
