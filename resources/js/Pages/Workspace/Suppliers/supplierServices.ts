import { searchText } from '../types'

export const supplierPositions = ['owner_position_id', 'custodian_position_id'] as const
export const supplierFields = ['legal_name', 'trade_name', ...supplierPositions]

export type Supplier = {
    id: number
    name: string
    legal_name?: string | null
    trade_name?: string | null
    owner_position_id?: number | null
    custodian_position_id?: number | null
    revision?: number
}

export type SupplierService = {
    id: number
    supplier_id: number
    company_id: number
    contracting_company_id: number | null
    contracting_restricted: boolean
    service: string
    owner_position_id: number
    starts_on: string | null
    ends_on: string | null
    criticality: string | null
    evaluation: string | null
    revision: number
}

export function supplierLabel(supplier: Supplier) {
    return supplier.trade_name || supplier.legal_name || supplier.name
}

export function supplierOption(supplier: Supplier) {
    const label = supplierLabel(supplier)
    return supplier.legal_name && label !== supplier.legal_name ? label + ' · ' + supplier.legal_name : label
}

export function supplierMatches(supplier: Supplier, query: string, positions?: ReadonlyMap<number, string>) {
    const names = supplierPositions.map(key => positions?.get(Number(supplier[key])))
    return searchText([supplier.name, supplier.legal_name, supplier.trade_name, '#' + supplier.id, ...names].join(' ')).includes(searchText(query))
}

function legalNameKey(name: string) {
    return name.normalize('NFC').trim().replace(/\s+/gu, ' ').toLocaleLowerCase('es')
}

export function matchingSupplierIds(visible: Supplier[], legalName: string, currentId?: number) {
    const key = legalNameKey(legalName)
    if (!key) return []
    return visible.filter(row => row.id !== currentId && row.legal_name && legalNameKey(row.legal_name) === key)
        .map(row => row.id)
}

type Period = Pick<SupplierService, 'starts_on' | 'ends_on'>

export function serviceStatus(period: Period, today: string) {
    if (period.ends_on && period.ends_on < today) return 'Finalizado'
    if (!period.starts_on) return 'Por confirmar'
    return period.starts_on > today ? 'Programado' : 'Vigente'
}

export function serviceSummary(rows: (Period & Pick<SupplierService, 'company_id' | 'service' | 'evaluation'>)[], today: string) {
    const open = rows.filter(row => serviceStatus(row, today) !== 'Finalizado')
    return {
        services: new Set(open.map(row => row.service.toLocaleLowerCase('es'))).size,
        companies: new Set(open.map(row => row.company_id)).size,
        pending: open.filter(row => !row.evaluation).length,
    }
}
