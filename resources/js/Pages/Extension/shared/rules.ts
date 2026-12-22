export const result = (minutes: number | null, limit: number) =>
    minutes === null ? 'Pendiente' : minutes <= limit ? 'Cumple' : 'Fuera de objetivo'

export const assessment = (entry: { passed_at: string | null; overdue: boolean }) =>
    entry.passed_at ? 'Aprobada' : entry.overdue ? 'Vencida' : 'Pendiente'

export const phase = (steps: { kind: string }[], kind: string) => steps.filter((item) => item.kind === kind).length + 1

export const series = (value: string) => [
    ...new Set(
        value
            .split('\n')
            .map((row) => row.trim())
            .filter(Boolean)
    ),
]

export const registerPage = (path: string, page: number, year?: number | null) =>
    path + '?page=' + page + (year ? '&year=' + year : '')
