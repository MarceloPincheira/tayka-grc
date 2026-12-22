import { expect, it } from 'vitest'
import { navigation } from '../../resources/js/navigation'
import { orderedRows, scopeHref } from '../../resources/js/Pages/Workspace/Shared/space'

it('conserva el alcance al pasar del panel a los controles sin tocar enlaces específicos', () => {
    expect(scopeHref('/controles', { company: 4, scope: 5 })).toBe('/controles?company_id=4&scope_id=5')
    expect(scopeHref('/inventario', { company: 4 })).toBe('/inventario?company=4')
    expect(scopeHref('/inventario?tab=processes', { company: 4, scope: 5 })).toBe('/inventario?tab=processes&company=4')
    expect(scopeHref('/inventario?impact=assets:5', { company: 4 })).toBe('/inventario?impact=assets:5')
    const nav = [
        '/asistencia-local',
        '/continuidad',
        '/cambios',
        '/capacitacion',
        '/privacidad',
        '/operaciones',
        '/incorporacion',
        '/revision-documental',
        '/revision-direccion',
    ]
    expect(
        navigation({ nav, roles: [], inventoryTypes: [] })
            .flatMap((g) => g.items.map((i) => i.href))
            .sort()
    ).toEqual(nav.sort())
})
it('ordena sin alterar la selección y mantiene el orden original por defecto', () => {
    const rows = [{ name: 'Zulu' }, { name: 'Álamo' }]
    expect(orderedRows(rows, 'asc')[0].name).toBe('Álamo')
    expect(orderedRows(rows, '')[0].name).toBe('Zulu')
})
