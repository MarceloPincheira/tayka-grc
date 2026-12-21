import { axis, level } from '../../../Design/riskMatrix'
import { riskBand, type GuidedMethod } from '../../../Design/guidedRisk'
import { analyzeGaps } from '../../Compliance/Maturity/maturityGap'

type Coordinate = {
    method: 'simple' | GuidedMethod
    score: number | null
    scale: number | null
    likelihood: number | null
    impact: number | null
}
export type MatrixPoint = Omit<Coordinate, 'method'> & { maximum: number | null; date: string | null }
export type DashboardRisk = Coordinate & MatrixPoint & {
    id: number; name: string; pending: boolean; critical: boolean | null
    inherent?: MatrixPoint | null
}

export function distribution(risks: DashboardRisk[], phase: 'inherent' | 'residual') {
    const points: DashboardRisk[] = []
    let missing = 0, withoutResidual = 0, withoutInherent = 0, pending = 0
    for (const risk of risks) {
        if (risk.score === null) {
            if (risk.inherent) withoutResidual++
            else missing++
        } else {
            if (!risk.inherent) withoutInherent++
            if (risk.pending) pending++
        }
        if (phase === 'inherent' && risk.inherent) points.push({ ...risk, ...risk.inherent, id: risk.id })
        if (phase === 'residual' && risk.score !== null) points.push(risk)
    }
    return { points, missing, withoutResidual, withoutInherent, pending }
}

export function riskGroups<T extends Coordinate>(items: T[]) {
    const groups = new Map<string, { method: T['method']; scale: number; cells: Map<string, T[]>; count: number }>()
    for (const item of items) {
        const { method, score, scale, likelihood, impact } = item
        if (score === null || !scale || !likelihood || !impact) continue
        const key = method + '-' + scale
        if (!groups.has(key)) groups.set(key, { method, scale, cells: new Map(), count: 0 })
        const group = groups.get(key)!
        const point = likelihood + '-' + impact
        if (!group.cells.has(point)) group.cells.set(point, [])
        group.cells.get(point)!.push(item)
        group.count++
    }
    return [...groups].map(([key, group]) => {
        const locations = [...group.cells.keys()].map(id => id.split('-').map(Number))
        return {
            ...group, key,
            rows: axis(group.scale, locations.map(([y]) => y)).reverse(),
            columns: axis(group.scale, locations.map(([, x]) => x)),
        }
    }).sort((a,b) => b.count - a.count)
}

export function cellBand(method: Coordinate['method'], scale: number, likelihood: number, impact: number, risks: Coordinate[]) {
    if (method === 'simple') return level({ scale, likelihood, impact })
    if (risks.length) return riskBand(method, Math.max(...risks.map(r => r.score!)))
}

export type GapCell = {
    company: string; service: string; applicable: boolean
    current: number | null; projected: number | null; target: number | null
}
export type GapControl = { id?: number; code: string; name: string; cells: GapCell[] }

export function gapSummary(controls: GapControl[]) {
    let applicable = 0
    const points = controls.flatMap(control => control.cells.flatMap(cell => {
        if (!cell.applicable) return []
        applicable++
        if (cell.current === null || cell.target === null) return []
        return [{
            label: [control.code, cell.company, cell.service].join(' · '),
            theme: control.code, controlKey: control.id ?? control.code + '|' + control.name, current: cell.current, projected: cell.projected, target: cell.target,
            gap: cell.target - cell.current,
        }]
    }))
    points.sort((a, b) => b.gap - a.gap)
    return { points, applicable, total: analyzeGaps(points).total }
}

/** Agrupa la leyenda sin modificar el orden ni la numeración del radar. */
export function groupGapPoints<T extends { theme: string, controlKey?: number | string }>(points: T[]): { code: string, items: { index: number, point: T }[] }[] {
    const groups = new Map<string | number, { index: number, point: T }[]>()
    points.forEach((point, index) => {
        const key = point.controlKey ?? point.theme
        const items = groups.get(key) ?? []
        items.push({ index: index + 1, point })
        groups.set(key, items)
    })
    return [...groups.values()].map(items => ({ code: items[0].point.theme, items }))
}
