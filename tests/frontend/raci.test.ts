import { describe, expect, it } from 'vitest'
import type { Activity, Directory } from '../../resources/js/Pages/Identity/Organization/organization'
import { buildMatrix, useRaciSort } from '../../resources/js/Pages/Identity/Organization/raci'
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
        corporateGroup: { name: null, revision: 0 },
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
        const ids = () => order.rows.value.map(row => row.item.id)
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
        expect(rows).toEqual([
            {
                item: asset, resource: 'Repositorio técnico', company: 'Filial ficticia del Pacífico', pending: [],
                cells: [['accountable_position_id', 'informed_position_id'], [], ['responsible_position_id', 'consulted_position_id']],
            },
            {
                item: supplier, resource: 'Proveedor de prueba', company: null, pending: [],
                cells: [[], ['responsible_position_id', 'accountable_position_id', 'consulted_position_id', 'informed_position_id'], []],
            },
        ])
    })

    it('combina el historial con el filtro de inventario sin mezclar elementos de igual identificador', () => {
        const client: Activity = { ...supplier, id: 2, type: 'clients' }
        const data = directory(asset, supplier, previous, client)
        const matrix = buildMatrix(data, '  ', true, 'assets')
        expect(matrix.rows.map(row => row.item)).toEqual([asset, previous])
        expect(matrix.columns.map(column => column.id)).toEqual([3, 8, 5])
        expect(matrix.rows[1].cells[2]).toEqual(['accountable_position_id'])
        expect(buildMatrix(data, '', false, 'clients').rows).toMatchObject([{ resource: 'Cliente de prueba', company: null }])
        expect(buildMatrix(data, 'cliente', true, 'suppliers')).toEqual({ columns: [], rows: [] })
    })

    it('vincula una actividad al proceso aunque otro activo tenga el mismo identificador', () => {
        const process: Activity = { ...asset, id: 10, type: 'processes' }
        const matrix = buildMatrix(directory(asset, process), '', false, 'processes')
        expect(matrix.rows).toMatchObject([{ item: process, resource: 'Control de respaldos', company: 'Filial ficticia del Pacífico' }])
    })

    it.each(['  REVISION  ', 'tecnico', 'DIRECCION', 'pacifico'])('busca «%s» y conserva todos los cargos de la fila', query => {
        const matrix = buildMatrix(directory(asset, supplier, previous), query, false, '')
        expect(matrix.rows.map(row => row.item)).toEqual([asset])
        expect(matrix.columns.map(column => column.id)).toEqual([3, 8])
    })

    it('mantiene pendientes los cargos ausentes sin convertir personas anteriores en columnas ni criterios de búsqueda', () => {
        const legacy: Activity = {
            ...previous, responsible_id: 8, responsible_position_id: null, accountable_position_id: null,
            consulted_position_id: null, informed_position_id: 99,
        }
        const data = directory(legacy)
        expect(buildMatrix(data, '', false, '')).toEqual({ columns: [], rows: [] })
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
