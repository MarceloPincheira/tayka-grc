import { describe, expect, it } from 'vitest'
import { assignmentDraft, currentHolders, organizationTab, profileFromQuery, searchAfterRename } from '../../resources/js/Pages/Identity/Organization/organization'

describe('Destinos de Organización', () => {
    it('preserva los dos contextos de Responsabilidades y el enlace antiguo a catálogos', () => {
        for (const target of ['raci', 'reasignacion', 'asignaciones', 'catalogos']) {
            expect(organizationTab(new URLSearchParams({ tab: target }), true)).toBe(target)
        }
        const legacy = new URLSearchParams('tab=asignaciones&catalog=positions')
        expect(organizationTab(legacy, true)).toBe('catalogos')
        expect(organizationTab(legacy, false)).toBe('personas')
    })

    it('limita los destinos de administración técnica y descarta pestañas desconocidas', () => {
        for (const target of ['raci', 'reasignacion', 'asignaciones', 'catalogos', 'guardias']) {
            expect(organizationTab(new URLSearchParams({ tab: target }), false)).toBe('personas')
        }
        expect(organizationTab(new URLSearchParams('tab=empresas'), false)).toBe('empresas')
        expect(organizationTab(new URLSearchParams('tab=guardias'), true)).toBe('personas')
    })

    it('mantiene la búsqueda al corregir el registro y la retira solo si ocultaría el resultado', () => {
        expect(searchAfterRename('  nunez ', 'Ana Núñez')).toBe('  nunez ')
        expect(searchAfterRename('Iván', 'Luis')).toBe('')
        expect(searchAfterRename('sur', 'Sede Austral', 'Sudáfrica del Sur')).toBe('sur')
    })

    it('resuelve el regreso desde Accesos por la ficha vinculada a la cuenta', () => {
        const people = [{ id: 10 }, { id: 7 }]
        const users = [{ id: 7, person_id: 10 }, { id: 8, person_id: null }, { id: 9, person_id: 11 }]
        const selected = (query: string) => profileFromQuery(new URLSearchParams(query), people, users)
        expect(selected('cuenta=7')).toBe(10)
        expect(selected('persona=7')).toBe(7)
        expect(selected('cuenta=8')).toBeUndefined()
        expect(selected('cuenta=9')).toBeUndefined()
        expect(selected('persona=99')).toBeUndefined()
    })
})

describe('Asignación desde una vacante', () => {
    it('agrupa los cargos vigentes por persona y empresa sin contar dos veces a un titular', () => {
        const assignment = {
            id: 1, person_id: 3, company_id: 7, area_id: 4, position_id: 5, function_id: 9,
            starts_at: '2000-01-01', ends_at: null,
        }
        const { byCompany, byPerson } = currentHolders([
            assignment,
            { ...assignment, id: 2, function_id: 10 },
            { ...assignment, id: 3, position_id: 6 },
            { ...assignment, id: 4, company_id: 8 },
            { ...assignment, id: 5, person_id: 4, starts_at: '2999-01-01' },
            { ...assignment, id: 6, person_id: 5, ends_at: '2001-01-01' },
            { ...assignment, id: 7, person_id: 6 },
        ], [
            { id: 3, terminated_at: null }, { id: 4, terminated_at: null },
            { id: 5, terminated_at: null }, { id: 6, terminated_at: '2002-01-01' },
        ])
        expect(byCompany.get(7)?.size).toBe(1)
        expect(byCompany.get(8)?.size).toBe(1)
        expect(byPerson.size).toBe(1)
        expect(byPerson.get(3)).toEqual([
            { company_id: 7, position_id: 5 }, { company_id: 7, position_id: 6 }, { company_id: 8, position_id: 5 },
        ])
    })

    it('precarga solo el cargo y la empresa vinculados, sin inventar una filial para la matriz corporativa', () => {
        expect(assignmentDraft({ position_id: 6, company_id: 13 })).toMatchObject({
            position_id: 6, company_id: 13, area_id: null, function_id: null, person_id: null, replaces_id: null,
        })
        expect(assignmentDraft({ position_id: 6, company_id: null })).toMatchObject({ position_id: 6, company_id: null })
        expect(assignmentDraft()).toMatchObject({ position_id: null, company_id: null })
    })
})
