import { describe, expect, it } from 'vitest'
import { matchingSupplierIds, supplierMatches, serviceStatus, serviceSummary } from '../../resources/js/Pages/Workspace/Suppliers/supplierServices'

describe('ficha común de proveedores', () => {
    it('encuentra razón social, nombre comercial y nombre de origen sin depender de acentos', () => {
        const supplier = { id: 42, name: 'Origen', trade_name: 'Ámbar', legal_name: 'Prestador de prueba SpA' }
        for (const query of ['ambar', 'prestador', ' origen ', '#42']) expect(supplierMatches(supplier, query)).toBe(true)
        expect(supplierMatches(supplier, 'Otro')).toBe(false)
    })

    it('busca por propietario y custodio de la ficha entre los cargos visibles', () => {
        const supplier = { id: 42, name: 'Servicios de prueba', owner_position_id: 7, custodian_position_id: 9 }
        const positions = new Map([[7, 'Gestión comercial'], [9, 'Operaciones'], [11, 'Finanzas']])
        expect(supplierMatches(supplier, 'gestion comercial', positions)).toBe(true)
        expect(supplierMatches(supplier, 'OPERACIONES', positions)).toBe(true)
        expect(supplierMatches(supplier, 'finanzas', positions)).toBe(false)
        expect(supplierMatches({ ...supplier, owner_position_id: null }, 'gestion', positions)).toBe(false)
        expect(supplierMatches(supplier, 'operaciones', new Map())).toBe(false)
    })

    it('avisa de otras razones sociales visibles aunque varíen mayúsculas y espacios', () => {
        const suppliers = [
            { id: 15, name: 'Origen A', legal_name: 'Talleres   Ámbar SpA' },
            { id: 20, name: 'Origen B', legal_name: 'TALLERES ÁMBAR SPA' },
            { id: 30, name: 'Talleres Ámbar SpA', trade_name: 'Talleres Ámbar SpA' },
        ]
        const name = '   talleres ámbar  spa '
        expect(matchingSupplierIds(suppliers, name)).toEqual([15, 20])
        expect(matchingSupplierIds(suppliers, name, 15)).toEqual([20])
        expect(matchingSupplierIds(suppliers.slice(1), name, 20)).toEqual([])
        expect(matchingSupplierIds(suppliers, 'Talleres Ámbar')).toEqual([])
        expect(matchingSupplierIds(suppliers, '   ')).toEqual([])
    })

    it('distingue vigencia desconocida, programada, vigente y finalizada', () => {
        const today = '2026-07-15'
        expect(serviceStatus({ starts_on: null, ends_on: null }, today)).toBe('Por confirmar')
        expect(serviceStatus({ starts_on: '2026-07-16', ends_on: null }, today)).toBe('Programado')
        expect(serviceStatus({ starts_on: today, ends_on: today }, today)).toBe('Vigente')
        expect(serviceStatus({ starts_on: null, ends_on: '2026-07-14' }, today)).toBe('Finalizado')
    })

    it('cuenta una vez cada servicio y empresa visibles e identifica cuántas relaciones siguen sin evaluar', () => {
        const first = { service: 'Tránsito', company_id: 1, starts_on: '2026-01-01', ends_on: null, evaluation: null }
        expect(serviceSummary([
            first, { ...first, company_id: 2, service: 'TRÁNSITO', evaluation: 'Conforme' },
            { ...first, service: 'Pagos', ends_on: '2026-02-01' },
        ], '2026-07-15')).toEqual({ services: 1, companies: 2, pending: 1 })
    })
})
