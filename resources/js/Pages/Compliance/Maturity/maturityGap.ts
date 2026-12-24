import type { Cell } from '../types'

type Observation = {
    current: number
    projected: number | null
    target: number
    gap: number
    theme: string
}

export function evaluationCount(count: number) {
    return count + (count === 1 ? ' evaluación' : ' evaluaciones')
}

export function maturityRange(values: number[]): [number, number] | null {
    return values.length ? [Math.min(...values), Math.max(...values)] : null
}

export function maturityTheme({ framework, code }: Pick<Cell, 'framework' | 'code'>) {
    if (framework === 'cis') return 'CIS Controls'
    if (framework === 'requirement') return 'Requisitos ISO 27001'
    switch (/^(?:A\.?)?([5-8])\.\d+$/i.exec(code.trim())?.[1]) {
        case '5': return 'Organizativos'
        case '6': return 'Personas'
        case '7': return 'Físicos'
        case '8': return 'Tecnológicos'
        default: return 'Otros del Anexo A'
    }
}

function mean(values: number[]) {
    if (!values.length) return null
    return Math.round(values.reduce((sum, value) => sum + value, 0) * 100 / values.length) / 100
}

export function gapAverages(rows: Omit<Observation, 'theme'>[]) {
    const projected = rows.map(row => row.projected).filter(level => level !== null)
    return {
        count: rows.length, projections: projected.length, projected: mean(projected),
        current: mean(rows.map(row => row.current)), target: mean(rows.map(row => row.target)),
        gap: mean(rows.map(row => row.gap)),
    }
}

export function analyzeGaps(rows: Observation[]) {
    const groups = new Map<string, Observation[]>()
    const counts = new Map<number, number>()
    for (const row of rows) {
        if (!groups.has(row.theme)) groups.set(row.theme, [])
        groups.get(row.theme)!.push(row)
        counts.set(row.gap, (counts.get(row.gap) ?? 0) + 1)
    }
    const gaps = [...counts].sort(([a], [b]) => a - b).map(([gap, count]) => ({ gap, count }))
    return {
        total: gapAverages(rows),
        themes: [...groups].map(([theme, group]) => ({ theme, ...gapAverages(group) })),
        minimum: gaps[0] ?? null,
        maximum: gaps.at(-1) ?? null,
    }
}

export function classifyGap(gap: number, analysis: ReturnType<typeof analyzeGaps>) {
    if (gap === 0) return 'Meta alcanzada'
    if (gap < 0) return 'Meta superada'
    if (analysis.minimum?.gap === analysis.maximum?.gap) return 'Brecha uniforme'
    if (gap === analysis.maximum?.gap) return 'Mayor brecha'
    if (gap === analysis.minimum?.gap) return 'Menor brecha'
    return 'Intermedia'
}

/** Conserva cada evaluación y reúne los alcances bajo su control. */
export function groupMaturity<T extends { cell: { control_id: number } }>(points: T[]): T[][] {
    const groups = new Map<number, T[]>()
    for (const point of points) {
        const id = point.cell.control_id
        const group = groups.get(id) ?? []
        group.push(point)
        groups.set(id, group)
    }
    return [...groups.values()]
}
