export type Counts = { invited: number; attended: number; passed: number; pending: number; overdue: number }

export type RosterRow = {
    company_id: number
    person_id: number
    name: string
    position_id: number
    position: string
    area_id: number
}

export function audience(rows: RosterRow[], company: number, areas: number[], positions: number[]) {
    const people = new Map<number, { id: number; name: string; positions: string[] }>()
    for (const row of rows) {
        if (row.company_id !== company) continue
        if ((areas.length || positions.length) && !areas.includes(row.area_id) && !positions.includes(row.position_id)) continue
        const person = people.get(row.person_id) ?? { id: row.person_id, name: row.name, positions: [] as string[] }
        if (!person.positions.includes(row.position)) person.positions.push(row.position)
        people.set(row.person_id, person)
    }
    return Array.from(people.values())
}

export type Question = { prompt: string; options: string[]; correct: number }
export type Material = { version: number; created_at: string; material: string; video_url: string | null; presentation: boolean }

export function parseQuiz(text: string): Question[] | null {
    if (text.length > 50000) return null
    let value: unknown
    try {
        value = JSON.parse(text.trim().replace(/^```(?:json)?\s*|\s*```$/gi, ''))
    } catch {
        return null
    }
    if (!Array.isArray(value) || !value.length || value.length > 10) return null
    const result: Question[] = []
    for (const q of value) {
        if (!q || typeof q.prompt !== 'string' || !q.prompt.trim() || q.prompt.length > 500) return null
        if (!Array.isArray(q.options) || q.options.length < 2 || q.options.length > 4) return null
        if (q.options.some((o: unknown) => typeof o !== 'string' || !o.trim() || o.length > 250)) return null
        const options: string[] = q.options.map((o: string) => o.trim())
        if (new Set(options.map(o => o.toLowerCase())).size !== options.length) return null
        if (!Number.isInteger(q.correct) || q.correct < 0 || q.correct >= options.length) return null
        result.push({ prompt: q.prompt.trim(), options, correct: q.correct })
    }
    return result
}
