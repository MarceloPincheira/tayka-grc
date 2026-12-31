import { describe, expect, it } from 'vitest'
import type { Activity, Directory } from '../../resources/js/Pages/Identity/Organization/organization'
import { activityDraft, buildMatrix, exclusionDraft, inventoryDraft, otherPositions, recipients, setInformationMode, useRaciSort } from '../../resources/js/Pages/Identity/Organization/raci'
import { computed, ref } from 'vue'

const asset: Activity = {
    id: 9, type: 'assets', resource_id: 1, activity: 'Revisión mensual',
    starts_at: '2026-02-01', ends_at: null,
    responsible_position_id: 8, accountable_position_id: 3, consulted_position_id: 8, informed_position_id: 3,
    responsible_id: null, accountable_id: null, consulted_id: null, informed_id: null,
}
const supplier: Activity = {
    ...asset, id: 7, type: 'suppliers', activity: 'Validar contrato',
    responsible_position_id: 6, accountable_position_id: 6, consulted_position_id: 6, informed_position_id: 6,
}
const previous: Activity = {
    ...asset, id: 4, starts_at: '2026-01-01', ends_at: asset.starts_at, accountable_position_id: 5,
}

function directory(...raci: Activity[]): Directory {
    return {
        raci, functional: true, bootstrap: false,
        users: [], employments: [], assignments: [], pending: [], vacancies: [],
        corporateGroup: { name: null, revision: 0, registration_company_id: null },
        canManageGroupScope: false, positionFunctions: [],
        groupLogo: { url: null, alignment: 'left', width: 160, revision: 0 },
        people: [{ id: 8, name: 'Persona anterior', contact: null, terminated_at: null, revision: 'v1' }],
        companies: [{ id: 2, name: 'Filial ficticia del Pacífico', country: 'CL', revision: 'v1' }],
        resources: {
            assets: [{ id: 1, name: 'Repositorio técnico', company_id: 2 }],
            processes: [{ id: 1, name: 'Control de respaldos', company_id: 2 }],
            suppliers: [{ id: 1, name: 'Proveedor de prueba' }],
            clients: [{ id: 1, name: 'Cliente de prueba' }],
        },
        catalogs: {
            areas: [], functions: [],
            positions: [
                { id: 3, name: 'Dirección' }, { id: 6, name: 'Jurídico' }, { id: 8, name: 'Operaciones' },
                { id: 5, name: 'Supervisión' }, { id: 1, name: 'Tesorería' },
            ].map(position => ({ ...position, description: null, revision: 1 })),
        },
    }
}

describe('Matriz RACI por cargo', () => {
    it('ordena por actividad y por la letra visible de cada cargo sin confundir columnas al filtrar', () => {
        const other = { ...asset, id: 11, activity: 'Control anual', responsible_position_id: 3, accountable_position_id: 8 }
        const data = directory(asset, supplier, other)
        const kind = ref<'assets' | ''>('')
        const matrix = computed(() => buildMatrix(data, '', false, kind.value))
        const order = useRaciSort(matrix)
        const ids = () => order.rows.value.filter(row => !row.item.automatic).map(row => row.item.id)
        order.toggle('activity')
        expect(ids()).toEqual([11, 9, 7])
        order.toggle('activity')
        expect(ids()).toEqual([7, 9, 11])
        order.toggle('8')
        expect(ids()).toEqual([11, 9, 7])
        order.toggle('8')
        expect(ids()).toEqual([9, 11, 7])
        kind.value = 'assets'
        expect(ids()).toEqual([9, 11])
        expect(order.rows.value[0].cells[1]).toEqual(['responsible_position_id', 'consulted_position_id'])
    })

    it('conserva el orden de las actividades y del catálogo, agrupa funciones y deja vacíos los cruces sin asignación', () => {
        const { columns, rows } = buildMatrix(directory(asset, supplier, previous), '', false, '')
        expect(columns).toEqual([{ id: 3, name: 'Dirección' }, { id: 6, name: 'Jurídico' }, { id: 8, name: 'Operaciones' }])
        expect(rows.filter(row => !row.item.automatic)).toEqual([
            {
                item: asset, conflict: false, resource: 'Repositorio técnico', company: 'Filial ficticia del Pacífico', pending: [],
                cells: [['accountable_position_id', 'informed_position_id'], [], ['responsible_position_id', 'consulted_position_id']],
            },
            {
                item: supplier, conflict: true, resource: 'Proveedor de prueba', company: null, pending: [],
                cells: [[], ['responsible_position_id', 'accountable_position_id', 'consulted_position_id', 'informed_position_id'], []],
            },
        ])
    })

    it('combina el historial con el filtro de inventario sin mezclar elementos de igual identificador', () => {
        const client: Activity = { ...supplier, id: 2, type: 'clients' }
        const data = directory(asset, supplier, previous, client)
        const matrix = buildMatrix(data, '  ', true, 'assets')
        expect(matrix.rows.map(row => row.item)).toEqual([asset, previous, expect.objectContaining({ automatic: true, type: 'assets' })])
        expect(matrix.columns.map(column => column.id)).toEqual([3, 8, 5])
        expect(matrix.rows[1].cells[2]).toEqual(['accountable_position_id'])
        expect(buildMatrix(data, '', false, 'clients').rows).toMatchObject([{ resource: 'Cliente de prueba', company: null }])
        expect(buildMatrix(data, 'cliente', true, 'suppliers')).toEqual({ columns: [], rows: [] })
    })

    it('vincula una actividad al proceso aunque otro activo tenga el mismo identificador', () => {
        const process: Activity = { ...asset, id: 10, type: 'processes' }
        const matrix = buildMatrix(directory(asset, process), '', false, 'processes')
        expect(matrix.rows).toMatchObject([
            { item: process, resource: 'Control de respaldos', company: 'Filial ficticia del Pacífico' },
            { item: { automatic: true, type: 'processes' }, resource: 'Control de respaldos' },
        ])
    })

    it.each(['  REVISION  ', 'tecnico', 'DIRECCION', 'pacifico'])('busca «%s» y conserva todos los cargos de la fila', query => {
        const matrix = buildMatrix(directory(asset, supplier, previous), query, false, '')
        expect(matrix.rows.filter(row => !row.item.automatic).map(row => row.item)).toEqual([asset])
        expect(matrix.columns.map(column => column.id)).toEqual([3, 8])
    })

    it('mantiene pendientes los cargos ausentes sin convertir personas anteriores en columnas ni criterios de búsqueda', () => {
        const legacy: Activity = {
            ...previous, responsible_id: 8, responsible_position_id: null, accountable_position_id: null,
            consulted_position_id: null, informed_position_id: 99,
        }
        const data = directory(legacy)
        expect(buildMatrix(data, 'Revisión mensual', false, '')).toEqual({ columns: [], rows: [] })
        const { rows, columns } = buildMatrix(data, '', true, '')
        expect(columns).toEqual([])
        expect(rows[0].cells).toEqual([])
        expect(rows[0].pending).toEqual(['responsible_position_id', 'accountable_position_id', 'consulted_position_id', 'informed_position_id'])
        expect(buildMatrix(data, 'persona anterior', true, '').rows).toEqual([])
    })

    it('muestra la actividad vigente aunque falte un cargo y conserva los demás roles', () => {
        const data = directory({ ...asset, responsible_position_id: null, responsible_id: 8 })
        const { rows } = buildMatrix(data, '', false, '')
        expect(rows[0].pending).toEqual(['responsible_position_id'])
        expect(rows[0].cells).toEqual([['accountable_position_id', 'informed_position_id'], ['consulted_position_id']])
    })
})

describe('Inventario automático de la matriz RACI', () => {
    it('busca y ordena por C e I y permite retirar cada asignación sin dejar pendientes opcionales', () => {
        const data = directory(asset)
        const entry = data.resources.assets[0]
        Object.assign(entry, { owner_position_id: 3, custodian_position_id: 8, consulted_position_id: 5, informed_position_id: 1 })
        Object.assign(data.resources.processes[0], { informed_position_id: 5 })
        const matrix = (query: string) => buildMatrix(data, query, false, '')
        expect(matrix('tesoreria').columns.map(column => column.id)).toEqual([3, 8, 5, 1])
        expect(matrix('tesoreria').rows).toMatchObject([{
            item: { automatic: true, type: 'assets' }, pending: [],
            cells: [['accountable_position_id'], ['responsible_position_id'], ['consulted_position_id'], ['informed_position_id']],
        }])
        const order = useRaciSort(computed(() => matrix('supervision')))
        order.toggle('5')
        expect(order.rows.value.map(row => row.item.type)).toEqual(['assets', 'processes'])
        order.toggle('5')
        expect(order.rows.value.map(row => row.item.type)).toEqual(['processes', 'assets'])
        entry.consulted_position_id = null
        expect(matrix('supervision').rows.map(row => row.item.type)).toEqual(['processes'])
        expect(matrix('tesoreria').rows[0].pending).toEqual([])
        entry.informed_position_id = null
        expect(matrix('tesoreria').rows).toEqual([])
        expect(matrix('repositorio').rows[1].pending).toEqual([])
    })

    it('incluye activos y proveedores sin actividades ni cargos y conserva sus identidades', () => {
        const data = directory()
        data.resources.suppliers.push({ id: 2, name: 'Proveedor de prueba' })
        const { rows, columns } = buildMatrix(data, '', false, '')
        expect(columns).toEqual([])
        expect(rows.map(row => row.resource)).toEqual(['Repositorio técnico', 'Control de respaldos', 'Proveedor de prueba', 'Proveedor de prueba'])
        expect(new Set(rows.map(row => row.item.id)).size).toBe(4)
        for (const row of rows) {
            if (!row.item.automatic) throw new Error('Se esperaba una fila de inventario')
            expect(inventoryDraft(row.item)).toMatchObject({
                consulted_position_ids: [], informed_position_ids: [], excluded_position_ids: [],
                previous_consulted_position_ids: [], previous_informed_position_ids: [], previous_excluded_position_ids: [],
            })
            expect(row.cells).toEqual([])
            expect(row.pending).toEqual(['responsible_position_id', 'accountable_position_id'])
        }
    })

    it('asocia R al custodio y A al propietario sin alterar actividades, incluso al cambiar un cargo', () => {
        const data = directory(asset, previous)
        const entry = data.resources.assets[0]
        entry.custodian_position_id = 6
        entry.owner_position_id = 3
        const current = () => buildMatrix(data, '', true, 'assets')
        expect(current().rows.map(row => row.item)).toEqual([asset, previous, expect.objectContaining({ automatic: true })])
        expect(current().rows[2]).toMatchObject({
            company: 'Filial ficticia del Pacífico', pending: [],
            cells: [['accountable_position_id'], ['responsible_position_id'], [], []],
        })
        entry.owner_position_id = 6
        expect(current().rows[2].cells[1]).toEqual(['responsible_position_id', 'accountable_position_id'])
        entry.custodian_position_id = null
        expect(current().rows[2].pending).toEqual(['responsible_position_id'])
        expect(current().rows[0].cells[2]).toEqual(['responsible_position_id', 'consulted_position_id'])
    })

    it('toma los cargos del proveedor sin confundirlos con su actividad y los actualiza al recargar', () => {
        const data = directory(supplier)
        const entry = data.resources.suppliers[0]
        entry.owner_position_id = 3
        entry.custodian_position_id = 8
        const matrix = (query: string) => buildMatrix(data, query, true, 'suppliers')
        expect(matrix('').rows).toHaveLength(2)
        expect(matrix('DIRECCION').rows).toMatchObject([{
            resource: entry.name, company: null, pending: [], cells: [['accountable_position_id'], ['responsible_position_id']],
        }])
        expect(matrix('juridico').rows.map(row => row.item)).toEqual([supplier])
        entry.owner_position_id = 8
        entry.custodian_position_id = null
        expect(matrix('operaciones').rows[0].pending).toEqual(['responsible_position_id'])
        expect(matrix('direccion').rows).toHaveLength(0)
    })

    it('ordena por nombre y cargo los proveedores aunque se haya usado el mismo identificador de activo', () => {
        const data = directory()
        data.resources.suppliers.push({ id: 2, name: 'Árbol', owner_position_id: 6 })
        const matrix = computed(() => buildMatrix(data, '', false, 'suppliers'))
        const order = useRaciSort(matrix)
        order.toggle('activity')
        expect(order.rows.value.map(row => row.resource)).toEqual(['Árbol', 'Proveedor de prueba'])
        order.toggle('activity')
        expect(order.rows.value[0].resource).toBe('Proveedor de prueba')
        order.toggle('6')
        expect(order.rows.value[0].item.accountable_position_id).toBe(6)
    })
})

it('filtra coincidencias R y A entre fichas y actividades sin ocultar los cargos anteriores', () => {
    const data = directory(asset, supplier)
    Object.assign(data.resources.processes[0], { owner_position_id: 3, custodian_position_id: 3 })
    const review = () => buildMatrix(data, '', false, '', true)
    expect(review().rows.map(row => row.resource)).toEqual(['Proveedor de prueba', 'Control de respaldos'])
    expect(review().rows.every(row => row.conflict)).toBe(true)
    expect(review().rows[1].cells[0]).toEqual(['responsible_position_id', 'accountable_position_id'])
    expect(buildMatrix(data, 'direccion', false, 'processes', true).rows).toHaveLength(1)
    data.resources.processes[0].custodian_position_id = 8
    expect(review().rows).toHaveLength(1)
    expect(buildMatrix(data, '', false, 'assets', true).rows).toHaveLength(0)
})

it.each(['assets', 'processes', 'suppliers'] as const)('prepara cargos y valores anteriores independientes para %s', type => {
    const data = directory()
    Object.assign(data.resources[type][0], { owner_position_id: 3, custodian_position_id: 8, consulted_position_id: 6, informed_position_id: 5 })
    const { item } = buildMatrix(data, '', false, type).rows[0]
    if (!item.automatic) throw new Error('Se esperaba una fila de inventario')
    const draft = inventoryDraft(item)
    expect(draft).toEqual({
        previous_owner_position_id: 3, previous_custodian_position_id: 8,
        owner_position_id: 3, custodian_position_id: 8,
        previous_consulted_position_ids: [6], previous_informed_position_ids: [5], previous_excluded_position_ids: [],
        consulted_position_ids: [6], informed_position_ids: [5], excluded_position_ids: [],
        inform_all_others: false, previous_inform_all_others: false,
    })
    draft.custodian_position_id = 6
    draft.consulted_position_ids.length = 0
    draft.informed_position_ids.push(1)
    expect(item.consulted_position_id).toBe(6)
    expect(item.informed_position_id).toBe(5)
    expect(draft.previous_consulted_position_ids).toEqual([6])
    expect(draft.previous_informed_position_ids).toEqual([5])
    expect(item.responsible_position_id).toBe(8)
    expect(draft.previous_custodian_position_id).toBe(8)
})

describe('Todos los demás cargos en I', () => {
    it('anticipa los nombres restantes aunque se repitan o falten R, A o C y admite que no quede nadie', () => {
        const { positions } = directory().catalogs
        expect(otherPositions(positions, [3, 3, null]).map(position => position.name))
            .toEqual(['Jurídico', 'Operaciones', 'Supervisión', 'Tesorería'])
        expect(otherPositions(positions.slice(0, 3), [3, 6, 8])).toEqual([])
    })

    it.each(['assets', 'processes', 'suppliers'] as const)('precarga la regla de %s y recalcula I al reasignar o ampliar el catálogo', type => {
        const data = directory()
        const entry = data.resources[type][0]
        Object.assign(entry, { custodian_position_id: 3, owner_position_id: 6, consulted_position_id: 8, inform_all_others: true })
        const matrix = (query = '') => buildMatrix(data, query, false, type)
        const { item } = matrix().rows[0]
        if (!item.automatic) throw new Error('Se esperaba una fila de inventario')
        expect(inventoryDraft(item)).toMatchObject({
            inform_all_others: true, previous_inform_all_others: true,
            informed_position_ids: [], previous_informed_position_ids: [],
        })
        expect(matrix('tesoreria').rows[0].cells).toEqual([
            ['responsible_position_id'], ['accountable_position_id'], ['consulted_position_id'],
            ['informed_position_id'], ['informed_position_id'],
        ])
        entry.consulted_position_id = 5
        data.catalogs.positions.push({ id: 10, name: 'Diseño', description: null, revision: 1 })
        expect(matrix('diseño').rows[0].cells.slice(2)).toEqual([
            ['informed_position_id'], ['consulted_position_id'], ['informed_position_id'], ['informed_position_id'],
        ])
        entry.inform_all_others = false
        entry.informed_position_id = 1
        expect(matrix('diseño').rows).toHaveLength(0)
        expect(matrix('tesoreria').columns.map(column => column.id)).toEqual([3, 6, 5, 1])
    })

    it('ordena las I generales junto a los cargos explícitos de las actividades y conserva la cobertura histórica', () => {
        const current = { ...asset, consulted_position_id: 6, informed_position_id: null, inform_all_others: true }
        const closed = { ...previous, informed_position_id: null, inform_all_others: true, informed_snapshot: [6] }
        const data = directory(current, closed)
        data.resources.assets[0].custodian_position_id = 1
        const matrix = computed(() => buildMatrix(data, '', true, 'assets'))
        const { rows, columns } = matrix.value
        expect(columns.map(column => column.id)).toEqual([3, 6, 8, 5, 1])
        expect(rows[0].cells).toEqual([
            ['accountable_position_id'], ['consulted_position_id'], ['responsible_position_id'],
            ['informed_position_id'], ['informed_position_id'],
        ])
        expect(rows[1].cells).toEqual([[], ['informed_position_id'], ['responsible_position_id', 'consulted_position_id'], ['accountable_position_id'], []])
        expect(rows.slice(0, 2).map(row => row.pending)).toEqual([[], []])
        expect(buildMatrix(data, 'tesoreria', true, 'assets').rows.map(row => row.item.id)).toEqual([9, 'assets-1'])
        const order = useRaciSort(matrix)
        order.toggle('1')
        expect(order.rows.value.map(row => row.item.id)).toEqual([9, 'assets-1', 4])
        order.toggle('1')
        expect(order.rows.value.map(row => row.item.id)).toEqual(['assets-1', 9, 4])
    })

    it('mantiene completa una actividad general cuando todos los cargos ya tienen R, A o C', () => {
        const data = directory({ ...asset, consulted_position_id: 6, informed_position_id: null, inform_all_others: true })
        data.catalogs.positions = data.catalogs.positions.slice(0, 3)
        expect(buildMatrix(data, '', false, '').rows[0]).toMatchObject({
            pending: [], cells: [['accountable_position_id'], ['consulted_position_id'], ['responsible_position_id']],
        })
    })
})

describe('Selección múltiple y excepciones por fila', () => {
    const general = {
        consulted_position_id: 6, consulted_position_ids: [6, 5], informed_position_id: null,
        informed_position_ids: [], excluded_position_ids: [1], inform_all_others: true,
    }
    const explicit = {
        ...general, informed_position_id: 1, informed_position_ids: [1, 10],
        excluded_position_ids: [], inform_all_others: false,
    }
    function example(...raci: Activity[]) {
        const data = directory(...raci)
        for (const id of [10, 11, 12]) data.catalogs.positions.push({ id, name: 'Cargo ' + id, description: null, revision: 1 })
        return data
    }

    it.each(['assets', 'processes', 'suppliers'] as const)('en %s la vista previa y la fila respetan cuatro roles, una excepción y nuevos cargos', type => {
        const data = example()
        const entry = data.resources[type][0]
        Object.assign(entry, general, { owner_position_id: 3, custodian_position_id: 8 })
        const matrix = () => buildMatrix(data, '', false, type)
        const { item, cells } = matrix().rows[0]
        if (!item.automatic) throw new Error('Falta la ficha')
        expect(matrix().columns.map(position => position.id)).toEqual([3, 6, 8, 5, 1, 10, 11, 12])
        expect(cells).toEqual([
            ['accountable_position_id'], ['consulted_position_id'], ['responsible_position_id'], ['consulted_position_id'],
            [], ['informed_position_id'], ['informed_position_id'], ['informed_position_id'],
        ])
        expect(buildMatrix(data, 'tesorería', false, type).rows).toHaveLength(1)
        const draft = inventoryDraft(item)
        expect(recipients(data.catalogs.positions, draft, [3, 8]).map(p => p.id)).toEqual([10, 11, 12])
        draft.excluded_position_ids.pop()
        expect(draft.previous_excluded_position_ids).toEqual([1])
        expect(item.excluded_position_ids).toEqual([1])
        expect(recipients(data.catalogs.positions, draft, [3, 8]).map(p => p.id)).toEqual([1, 10, 11, 12])
        data.catalogs.positions.push({ id: 13, name: 'Nuevo', description: null, revision: 1 })
        expect(matrix().rows[0].cells.filter(cell => cell.includes('informed_position_id'))).toHaveLength(4)
        entry.owner_position_id = 1
        expect(matrix().rows[0].cells[4]).toEqual(['accountable_position_id'])
        entry.owner_position_id = 3
        expect(matrix().rows[0].cells[4]).toEqual([])
    })

    it('mantiene las listas específicas, permite retirarlas y descarta excepciones al cambiar de modo', () => {
        const data = example({ ...asset, ...explicit })
        const draft = activityDraft(data.raci[0], '')
        expect(draft).toMatchObject({ previous_id: asset.id, consulted_position_ids: [6, 5], informed_position_ids: [1, 10] })
        expect(draft).not.toHaveProperty('informed_position_id')
        expect(recipients(data.catalogs.positions, draft, [3, 8]).map(p => p.id)).toEqual([1, 10])
        expect(buildMatrix(data, 'Cargo 10', false, 'assets').rows[0].cells.slice(3)).toEqual([
            ['consulted_position_id'], ['informed_position_id'], ['informed_position_id'],
        ])
        setInformationMode(draft, 'all')
        expect(draft.informed_position_ids).toEqual([])
        draft.excluded_position_ids.push(10)
        expect(recipients(data.catalogs.positions, draft, [3, 8]).map(p => p.id)).toEqual([1, 11, 12])
        setInformationMode(draft, 'none')
        expect(draft.excluded_position_ids).toEqual([])
        expect(draft.inform_all_others).toBe(false)
        expect(recipients(data.catalogs.positions, draft, [3, 8])).toEqual([])
        expect(data.raci[0].informed_position_ids).toEqual([1, 10])
    })

    it('prepara la exclusión desde la celda sin mutar la fila ni el estado anterior y conserva la versión manual', () => {
        const item = { ...asset, ...general }
        const data = example(item)
        Object.assign(data.resources.assets[0], general, { owner_position_id: 3, custodian_position_id: 8 })
        const [manual, automatic] = buildMatrix(data, '', false, 'assets').rows
        const edit = exclusionDraft(manual.item, 10)
        expect(edit).toMatchObject({ previous_id: item.id, consulted_position_ids: [6, 5], excluded_position_ids: [1, 10] })
        expect(recipients(data.catalogs.positions, edit, [3, 8]).map(p => p.id)).toEqual([11, 12])
        expect(exclusionDraft(automatic.item, 11)).toMatchObject({
            previous_excluded_position_ids: [1], excluded_position_ids: [1, 11], previous_consulted_position_ids: [6, 5],
        })
        expect(automatic.item.excluded_position_ids).toEqual([1])
        expect(item.excluded_position_ids).toEqual([1])
    })

    it('ordena exclusiones frente a I y muestra solo la cobertura histórica en la actividad cerrada', () => {
        const data = example({ ...asset, ...explicit }, { ...asset, ...general, id: 42, ends_at: '2026-03-04', informed_snapshot: [11] })
        const matrix = computed(() => buildMatrix(data, '', true, 'assets'))
        const order = useRaciSort(matrix)
        order.toggle('1')
        expect(order.rows.value.map(r => r.item.id)).toEqual([42, 9, 'assets-1'])
        order.toggle('1')
        expect(order.rows.value.map(r => r.item.id)).toEqual([9, 42, 'assets-1'])
        expect(matrix.value.rows[1].cells.slice(4)).toEqual([[], [], ['informed_position_id']])
        expect(buildMatrix(data, 'Cargo 12', true, 'assets').rows).toEqual([])
    })

    it('la actividad sin I explícitamente elegida no queda pendiente', () => {
        const data = example({ ...asset, ...general, excluded_position_ids: [], inform_all_others: false })
        expect(buildMatrix(data, '', false, 'assets').rows[0].pending).toEqual([])
    })
})
