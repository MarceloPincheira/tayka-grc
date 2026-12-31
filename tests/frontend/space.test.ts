import { expect, it, vi } from 'vitest'
import { ref } from 'vue'
import { navigation } from '../../resources/js/navigation'
import { useTableSort } from '../../resources/js/Design/tableSort'
import { personal, scopeFrom, scopeHref, useSavedSort } from '../../resources/js/Pages/Workspace/Shared/space'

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
        '/incorporacion',
        '/revision-direccion',
    ]
    expect(
        navigation({ nav, roles: [], inventoryTypes: [] })
            .flatMap((g) => g.items.map((i) => i.href))
            .sort()
    ).toEqual(nav.sort())
})
it('mantiene los clientes del grupo visibles desde una empresa, incluso con un enlace anterior', () => {
    expect(scopeHref('/inventario?tab=clients', { company: 4 })).toBe('/inventario?tab=clients')
    expect(scopeFrom('/inventario?tab=clients&company=4').company).toBeFalsy()
    expect(scopeHref('/inventario?tab=suppliers', { company: 4 })).toBe('/inventario?tab=suppliers&company=4')
    expect(scopeFrom('/inventario?tab=contracts&company=4').company).toBe('4')
})
it('sincroniza el orden por registro con las vistas guardadas sin cambiar los datos originales', () => {
    const rows = [{ name: 'Zulu' }, { name: 'Álamo' }]
    const order = useTableSort(() => rows, { record: row => row.name })
    const saved = useSavedSort(order, () => ({}))
    saved.value = 'asc'
    expect(order.rows.value[0].name).toBe('Álamo')
    order.toggle('record')
    expect(saved.value).toBe('desc')
    saved.value = ''
    expect(order.direction('record')).toBe('none')
    expect(order.rows.value[0].name).toBe('Zulu')
})
it.each(['company', 'contact', 'dimension', 'actions'])('guarda y restaura el orden de %s solo si la columna está disponible', column => {
    const rows = [{ value: 2 }, { value: 10 }]
    const order = useTableSort(() => rows, { [column]: row => row.value })
    const columns = ref<Record<string, string>>({ [column]: 'Columna de prueba' })
    const saved = useSavedSort(order, () => columns.value)
    order.toggle(column)
    expect(saved.value).toBe(column + ':asc')
    order.toggle(column)
    const option = saved.value
    expect(option).toBe(column + ':desc')
    saved.value = ''
    expect(order.rows.value[0].value).toBe(2)
    saved.value = option
    expect(order.rows.value[0].value).toBe(10)
    columns.value = {}
    saved.value = option
    expect(order.direction(column)).toBe('none')
    expect(saved.value).toBe('')
})

it('conserva el motivo de validación del lote mientras protege los errores de autorización', async () => {
    const reason = 'El cargo ya está informado. Modifica la matriz RACI.'
    const reply = (status: number) => Response.json({ errors: { position: [reason] } }, { status })
    vi.stubGlobal('document', { cookie: '' })
    vi.stubGlobal('fetch', vi.fn().mockResolvedValueOnce(reply(422)).mockResolvedValueOnce(reply(403)))
    try {
        await expect(personal('/lote', {})).rejects.toMatchObject({ message: '422', errors: { position: [reason] } })
        await expect(personal('/lote', {})).rejects.not.toHaveProperty('errors')
    } finally {
        vi.unstubAllGlobals()
    }
})
