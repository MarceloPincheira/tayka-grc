import { axis, level, levels, sameCell, validPoint, withBandMark, type RiskPoint } from './riskMatrix'

export type GuidedMethod = 'asset' | 'process'
export type RiskFactors = Partial<Record<
    'confidentiality' | 'integrity' | 'availability' | 'threat' | 'vulnerability'
    | 'exposure' | 'frequent' | 'participation' | 'incidents' | 'severity'
    | 'application' | 'monitoring' | 'responsibility' | 'prevention' | 'documentation',
    number
>> & { control_type?: 'none' | 'specific' | 'general' }

export interface GuidedPoint extends RiskPoint {
    score: number
    factors?: RiskFactors | null
    id?: number
    baseline_id?: number | null
}

const low = 'bg-success-soft text-success'
const medium = 'bg-warning-soft text-warning'
const high = 'bg-orange-200 text-orange-950'
const critical = 'bg-rose-200 text-rose-950'
export const riskBands = {
    asset: [
        { label: 'Bajo', range: '1–4', upper: 4, style: low },
        { label: 'Medio', range: '> 4 a 18', upper: 18, style: medium },
        { label: 'Alto', range: '> 18 a 48', upper: 48, style: high },
        { label: 'Crítico', range: '> 48 a 80', upper: 80, style: critical },
    ].map(withBandMark),
    process: [
        { label: 'Bajo', range: '0 a < 3', upper: 3, style: low },
        { label: 'Moderado', range: '3 a < 5', upper: 5, style: medium },
        { label: 'Alto', range: '5 a < 10', upper: 10, style: high },
        { label: 'Crítico', range: '10 a < 15', upper: 15, style: critical },
        { label: 'Extremo', range: '15–25', upper: 25, style: 'bg-rose-900 text-on-inverse' },
    ].map(withBandMark),
}

export function riskBand(method: GuidedMethod, score: number) {
    const bands = riskBands[method]
    return bands.find(band => method === 'asset' ? score <= band.upper : score < band.upper) ?? bands[bands.length - 1]
}

const assetBaseBands = [
    { label: 'Bajo', range: '1–4', upper: 4, style: low },
    { label: 'Medio', range: '5–8', upper: 8, style: medium },
    { label: 'Alto', range: '9–12', upper: 12, style: high },
    { label: 'Crítico', range: '13–16', upper: 16, style: critical },
].map(withBandMark)

export function riskBaseBands(method: GuidedMethod | 'simple', scale: number) {
    if (method === 'asset') return assetBaseBands
    if (method === 'process') return riskBands.process
    return scale === 5 ? levels : []
}

export function riskBaseBand(method: GuidedMethod | 'simple', scale: number, likelihood: number, impact: number) {
    const base = likelihood * impact
    if (method === 'asset') return assetBaseBands.find(band => base <= band.upper)
    if (method === 'process') return riskBand(method, base)
    return level({ scale, likelihood, impact })
}

export const formatRisk = new Intl.NumberFormat('es', { maximumFractionDigits: 2 }).format

function total(values: Array<number | undefined>, min: number, max: number) {
    if (!values.every((n): n is number => n !== undefined && Number.isInteger(n) && n >= min && n <= max)) return
    return values.reduce((sum, n) => sum + n, 0)
}

const multipliers = {
    specific: [1, 0.8, 0.6, 0.4, 0.2],
    general: [1, 0.95, 0.9, 0.85, 0.8],
}

export function controlFactor(factors: RiskFactors): { grade?: number, factor: number } | undefined {
    const { control_type, application, monitoring, responsibility, prevention, documentation } = factors
    if (control_type === undefined || control_type === 'none') return { factor: 1 }
    if (control_type !== 'specific' && control_type !== 'general') return
    const sum = total([application, monitoring, responsibility, prevention, documentation], 1, 5)
    if (sum === undefined) return
    const grade = Math.round(sum / 5)
    return { grade, factor: multipliers[control_type][grade - 1] }
}

function multiplier(method: GuidedMethod, factors: RiskFactors) {
    if (method === 'process') return controlFactor(factors)?.factor
    const sum = total([factors.confidentiality, factors.integrity, factors.availability], 1, 5)
    if (sum !== undefined) return sum / 3
}

function score(likelihood: number, impact: number, factor: number) {
    return Math.round(likelihood * impact * factor * 100) / 100
}

export function calculateRisk(method: GuidedMethod, factors: RiskFactors) {
    const factor = multiplier(method, factors)
    if (factor === undefined) return
    let likelihood = factors.threat
    let impact = factors.vulnerability
    if (method === 'process') {
        const yes = total([factors.exposure, factors.frequent, factors.participation, factors.incidents], 0, 1)
        if (yes === undefined) return
        likelihood = yes + 1
        impact = factors.severity
    }
    if (likelihood === undefined || impact === undefined) return
    const point = { likelihood, impact, scale: method === 'asset' ? 4 : 5 }
    if (!validPoint(point)) return
    return { ...point, score: score(likelihood, impact, factor), factors: { ...factors } }
}

export function guidedRows(method: GuidedMethod, reference?: GuidedPoint | null) {
    const scale = method === 'asset' ? 4 : 5
    const factor = multiplier(method, reference?.factors ?? {})
    const columns = axis(scale, [])
    return [...columns].reverse().map(likelihood => ({
        likelihood,
        cells: columns.map(impact => ({
            likelihood, impact, scale,
            score: factor === undefined ? undefined : score(likelihood, impact, factor),
        })),
    }))
}

function sameBaseline(reference: GuidedPoint, point: GuidedPoint) {
    if (reference.scale !== point.scale) return false
    const base = reference.baseline_id ?? reference.id
    const other = point.baseline_id ?? point.id
    if (base !== undefined && other !== undefined) return base === other
    const keys = reference.scale === 4
        ? ['confidentiality', 'integrity', 'availability'] as const
        : ['exposure', 'frequent', 'participation', 'incidents', 'severity'] as const
    return keys.every(key => reference.factors?.[key] === point.factors?.[key])
}

export function matchesReference(cell: RiskPoint, reference?: GuidedPoint | null, point?: GuidedPoint | null) {
    if (!reference || !point || !sameCell(cell, point) || cell.score !== point.score) return false
    return sameBaseline(reference, point)
}

export function guidedDifference(residual: GuidedPoint, projected: GuidedPoint) {
    if (!sameBaseline(residual, projected)) return
    const delta = Math.round((projected.score - residual.score) * 100) / 100
    if (delta === 0) return 'Coincide con el residual actual.'
    const points = Math.abs(delta) === 1 ? '1 punto' : formatRisk(Math.abs(delta)) + ' puntos'
    return points + (delta > 0 ? ' más' : ' menos') + ' que el residual actual.'
}
