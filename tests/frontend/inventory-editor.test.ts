import { describe, expect, it } from 'vitest'
import { editDraft, inventoryHeading } from '../../resources/js/Pages/Workspace/Inventory/inventoryEditor'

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
        expect(editDraft('suppliers', record)).toEqual({})
    })

    it('permite corregir sin mutar la fila y sin completar datos desconocidos', () => {
        const draft = editDraft('assets', { ...record, kind: null })
        expect(draft.kind).toBe('')
        draft.name = 'Otro'
        expect(record.name).toBe('Registro')
    })
})
