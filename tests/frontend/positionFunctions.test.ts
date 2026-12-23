import { describe, expect, it } from 'vitest'
import { functionChoices, positionProfiles, searchPositions } from '../../resources/js/Pages/Identity/Organization/positionFunctions'

const entry = (id: number, name: string, description = '') => ({ id, name, description, revision: 1 })
const functions = [entry(1, 'Inventariar'), entry(2, 'Revisión', 'Verificar autorización'), entry(3, 'Supervisar')]
const positions = [entry(6, 'Encargado'), entry(7, 'Comité')]
const pair = (position_id: number, function_id: number) => ({ position_id, function_id })
const links = [pair(6,2), pair(7,2), pair(7,3)]

describe('Funciones de cada cargo', () => {
    it('encuentra el texto de Recursos Humanos sin convertirlo en actividades', () => {
        const position = { ...positions[0], duties: '• Preparar informes.\n• Coordinar las auditorías.' }
        const profiles = positionProfiles([position, positions[1]], functions, [], [])
        expect(searchPositions(profiles, 'auditorias').map(p => p.position.id)).toEqual([6])
        expect(profiles[0].defined).toEqual([])
    })
    it('distingue la definición de las actividades anteriores sin duplicados ni suposiciones', () => {
        const profiles = positionProfiles(positions, functions, links, [pair(6,1),pair(6,1),pair(6,2),pair(6,99)])
        expect(profiles[0].defined).toEqual([functions[1]])
        expect(profiles[0].assigned).toEqual([functions[0]])
        expect(profiles[1].defined).toEqual(functions.slice(1))
        expect(profiles[1].assigned).toEqual([])
    })
    it('busca por la actividad o su descripción, con y sin acentos', () => {
        const profiles = positionProfiles(positions, functions, links, [pair(6,1)])
        expect(searchPositions(profiles, 'autorizacion')).toHaveLength(2)
        expect(searchPositions(profiles, 'Inventariar').map(item => item.position.id)).toEqual([6])
        expect(searchPositions(profiles, 'comite').map(item => item.position.id)).toEqual([7])
    })
    it('agrupa opciones sin ocultar actividades que ya se usaron en las asignaciones', () => {
        expect(functionChoices(functions, links, 6)).toEqual({ defined: [functions[1]], others: [functions[0], functions[2]] })
        expect(functionChoices(functions, links, null)).toEqual({ defined: [], others: functions })
    })
})
