const editable: Record<string, string[]> = {
    assets: ['name', 'kind', 'sensitivity', 'criticality'],
    services: ['name'],
    processes: ['name'],
    clients: ['name'],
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
