import { supplierFields, supplierLabel, type Supplier } from '../Suppliers/supplierServices'
import { positionConflict, type PositionId } from '../../../positionConflict'

export { positionConflict }

export function conflictingAssets(assets: { id: number, custodian_position_id?: PositionId }[], ids: number[], owner: PositionId) {
    const selected = new Set(ids)
    return assets.filter(asset => selected.has(asset.id) && positionConflict(owner, asset.custodian_position_id))
        .map(asset => asset.id)
}

export function inventoryHeading(type: string, row: Supplier & { service?: string; api?: string }) {
    if (type === 'contracts') return row.service ?? ''
    if (type === 'integrations') return row.api ?? ''
    if (type === 'suppliers') return supplierLabel(row)
    return row.name
}

export const clientFieldGroups = [
    {
        legend: 'Identificación comercial',
        fields: [
            { key: 'name', label: 'Nombre', max: 180 },
            { key: 'legal_name', label: 'Razón social', max: 180 },
            { key: 'tax_id', label: 'Identificación fiscal', max: 64 },
            { key: 'country', label: 'País', max: 100 },
        ],
    },
    {
        legend: 'Contacto comercial',
        fields: [
            { key: 'contact_name', label: 'Persona de contacto', max: 180 },
            { key: 'contact_email', label: 'Correo de contacto', max: 254 },
            { key: 'contact_phone', label: 'Teléfono de contacto', max: 40 },
        ],
    },
]
export const clientFields = clientFieldGroups.flatMap(group => group.fields)

const editable: Record<string, string[]> = {
    assets: ['name', 'kind', 'sensitivity', 'criticality'],
    services: ['name'],
    processes: ['name'],
    suppliers: supplierFields,
    clients: clientFields.map(field => field.key),
    contracts: ['service', 'criticality', 'evaluation'],
    integrations: ['api', 'environment', 'data', 'operations', 'permissions'],
}

export function editDraft(type: string, record: Record<string, unknown>): Record<string, string> {
    return Object.fromEntries((editable[type] ?? []).map(key => [key, String(record[key] ?? '')]))
}

export const editTitle: Record<string, string> = {
    assets: 'Editar activo', services: 'Editar servicio', processes: 'Editar proceso',
    clients: 'Editar cliente', contracts: 'Editar contrato', integrations: 'Editar integración',
    suppliers: 'Identidad del proveedor',
}

export type AssetCoding = { id: number; name: string; prefix: string; active: boolean; in_use?: boolean }

export type InventoryEdge = { id?: number; source: string; target: string; reason: string; edit_version?: string }
