export type Item = { id: number; name: string; criticality?: string | null }
export type Action = Item & { due_on: string; owner_position_id: number; progress: number }
export type Revision = { version: number; author_id: number; created_at: string }
export type Summary = Item & {
    owner_position_id: number
    company_id: number
    owner: string
    company: string
    version: number
    status?: string
    due_on?: string
    starts_on?: string
}
export type RegisterProps<T extends Summary> = {
    companies: Item[]
    positions: Item[]
    sources: Record<number, Record<string, Item[]>>
    records: Summary[]
    page: number
    more: boolean
    manage: boolean
    abilities: Record<string, boolean>
    detail: T | null
    year?: number | null
}
export const shortDate = (date: string) => date.slice(0, 10).split('-').reverse().join('/')
export const moment = (date: string) => shortDate(date) + ' · ' + date.slice(11, 16) + ' UTC'
export const role = (items: Item[] | undefined, id: number) =>
    items?.find((item) => item.id === Number(id))?.name ?? 'Cargo ' + id
export const describe = (items: Item[]) =>
    items.map((i) => i.name + (i.criticality ? ' · ' + i.criticality : '')).join(', ') || 'Sin vínculos visibles'
export const pick = (items?: Item[]) => items?.map((row) => row.id) ?? []
