export type Entry = { id: number, name: string }
export type Mapping = Entry & { columns: { field: string, header: string }[] }
export type Batch = { id: number, template_id: number, created_at: string, reverted_at: string | null }
export type Row = {
    number: number
    key: string
    fields: Record<string, string>
    before: Record<string, string | number> | null
    done?: number
    choices: Record<string, string>
    choice?: string
    error: string | null
}
export type Plan = Pick<Batch, 'id' | 'template_id' | 'reverted_at'> & {
    revision: string
    rows: Row[]
    protected: number[]
}
