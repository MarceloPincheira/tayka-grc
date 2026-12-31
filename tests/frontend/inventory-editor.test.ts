import { describe, expect, it } from 'vitest'
import { conflictingAssets, editDraft, inventoryHeading, positionConflict } from '../../resources/js/Pages/Workspace/Inventory/inventoryEditor'

describe('separación de propietario y custodio', () => {
    it('compara cargos por identificador sin exigir los que faltan', () => {
        expect(positionConflict('8', 8)).toBe(true)
        expect(positionConflict(8, '9')).toBe(false)
        expect(positionConflict('', '')).toBe(false)
        expect(positionConflict(null, undefined)).toBe(false)
        expect(positionConflict(8, null)).toBe(false)
    })

    it('deja corregir otros datos de una ficha antigua o retirar un cargo, pero bloquea una nueva coincidencia', () => {
        const original = { owner_position_id: '8', custodian_position_id: '8' }
        expect(positionConflict(8, 8, original)).toBe(false)
        expect(positionConflict('', 8, original)).toBe(false)
        expect(positionConflict(8, 9, original)).toBe(false)
        expect(positionConflict(9, 9, original)).toBe(true)
        expect(positionConflict(8, 8, { ...original, owner_position_id: '7' })).toBe(true)
    })

    it('detecta solo los activos seleccionados cuyo custodio coincide con el propietario del lote', () => {
        const assets = [
            { id: 1, custodian_position_id: 3 },
            { id: 2, custodian_position_id: '3' },
            { id: 4, custodian_position_id: null },
            { id: 5, custodian_position_id: 7 },
        ]
        expect(conflictingAssets(assets, [2, 4, 5], 3)).toEqual([2])
        expect(conflictingAssets(assets, [1, 2, 4], 7)).toEqual([])
        expect(conflictingAssets(assets, [4], undefined)).toEqual([])
    })
})

describe('edición contextual del inventario', () => {
    const record = {
        id: 8, company_id: 3, name: 'Registro', owner_position_id: 1, custodian_position_id: 2,
        kind: 'Sistema', sensitivity: 'Interna', criticality: 'Alta', service: 'Respaldo',
        service_id: 9, supplier_id: 10, client_id: 11, starts_on: '2025-01-01', evaluation: 'Conforme',
        api: 'Consulta', environment: 'Pruebas', permissions: 'Lectura', data: 'Claves', operations: 'Listar',
        reason: 'Conectividad', source: 'assets:1', target: 'services:9', edit_version: 'abc',
    }

    it('identifica cada registro por el título que se muestra al ordenar y buscar', () => {
        expect(inventoryHeading('contracts', record)).toBe('Respaldo')
        expect(inventoryHeading('integrations', record)).toBe('Consulta')
        expect(inventoryHeading('clients', record)).toBe('Registro')
        expect(inventoryHeading('suppliers', { ...record, trade_name: 'Proveedor ficticio' })).toBe('Proveedor ficticio')
    })

    it('presenta solo atributos corregibles de cada categoría', () => {
        expect(editDraft('assets', record)).toEqual({ name: 'Registro', kind: 'Sistema', sensitivity: 'Interna', criticality: 'Alta' })
        for (const type of ['processes', 'services']) {
            expect(editDraft(type, record)).toEqual({ name: 'Registro' })
        }
        expect(editDraft('clients', { ...record, legal_name: 'Entidad de prueba', contact_email: null })).toEqual({
            name: 'Registro', legal_name: 'Entidad de prueba', tax_id: '', country: '',
            contact_name: '', contact_email: '', contact_phone: '',
        })
        expect(editDraft('contracts', record)).toEqual({ service: 'Respaldo', criticality: 'Alta', evaluation: 'Conforme' })
        expect(editDraft('integrations', record)).toEqual({
            api: 'Consulta', environment: 'Pruebas', permissions: 'Lectura', data: 'Claves', operations: 'Listar',
        })
        expect(editDraft('suppliers', record)).toEqual({
            legal_name: '', trade_name: '', owner_position_id: '1', custodian_position_id: '2',
        })
    })

    it('abre la ficha de proveedor con los cargos ausentes en blanco y sin copiar el nombre de origen', () => {
        expect(editDraft('suppliers', { name: 'Nombre anterior' })).toEqual({
            legal_name: '', trade_name: '', owner_position_id: '', custodian_position_id: '',
        })
        expect(editDraft('suppliers', { trade_name: 'Marca de prueba', owner_position_id: 3, custodian_position_id: null })).toEqual({
            legal_name: '', trade_name: 'Marca de prueba', owner_position_id: '3', custodian_position_id: '',
        })
    })

    it('permite corregir sin mutar la fila y sin completar datos desconocidos', () => {
        const draft = editDraft('assets', { ...record, kind: null })
        expect(draft.kind).toBe('')
        draft.name = 'Otro'
        expect(record.name).toBe('Registro')
    })
})
