import { validPoint, validScale } from '../../Design/riskMatrix'

type Phase = 'inherent' | 'residual'
type Method = 'process' | 'asset' | 'simple'
type Point = { likelihood: number; impact: number; scale: number; score: number }
type Risk = { method?: Method; inherent?: Point | null; residual?: Point | null }
export type RiskScale = { method: Method; scale: number }

const methodOrder: Method[] = ['process', 'asset', 'simple']
export const axisLimit = 10

export function averageScore(items: { point: Point }[]) {
    // Sumar centésimas conserva el punto medio al redondear el promedio de puntajes registrados.
    const hundredths = items.reduce((total, item) => total + Math.round(item.point.score * 100), 0)
    return Math.round(hundredths / items.length) / 100
}

export function riskScales(records: Risk[]) {
    const options = new Map<string, RiskScale & { key: string }>()
    for (const record of records) {
        const method = record.method ?? 'simple'
        const scales = method === 'process' ? [5] : method === 'asset' ? [4]
            : [record.inherent?.scale, record.residual?.scale].filter((scale): scale is number => scale !== undefined && validScale(scale))
        for (const scale of scales.length ? scales : [5]) {
            const key = method + '-' + scale
            options.set(key, { method, scale, key })
        }
    }
    return [...options.values()].sort((a, b) => methodOrder.indexOf(a.method) - methodOrder.indexOf(b.method) || a.scale - b.scale)
}

export function riskDistribution<T extends Risk>(records: T[], { method, scale }: RiskScale) {
    const cohort = records.filter(record => (record.method ?? 'simple') === method)
    const levels = scale <= axisLimit ? Array.from({ length: scale }, (_, index) => index + 1) : []
    // Ambas fases comparten los ejes aunque una no tenga evaluaciones.
    const rows = new Set(levels)
    const columns = new Set(levels)
    function summarize(phase: Phase) {
        const cells = new Map<string, { record: T; point: Point }[]>()
        let count = 0
        for (const record of cohort) {
            const point = record[phase]
            if (!point || point.scale !== scale || !validPoint(point)) continue
            rows.add(point.likelihood)
            columns.add(point.impact)
            const key = point.likelihood + '-' + point.impact
            const cell = cells.get(key) ?? []
            cell.push({ record, point })
            cells.set(key, cell)
            count++
        }
        return { cells, count }
    }
    const inherent = summarize('inherent')
    const residual = summarize('residual')
    return { inherent, residual, rows: [...rows].sort((a, b) => b - a), columns: [...columns].sort((a, b) => a - b) }
}
