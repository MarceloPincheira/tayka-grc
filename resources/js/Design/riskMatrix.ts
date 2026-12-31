export interface RiskPoint {
    likelihood: number
    impact: number
    scale: number
    score?: number
    assessed_on?: string
}

export function withBandMark<T extends { label: string }>(band: T) {
    return { ...band, mark: band.label[0] }
}

// Umbrales ilustrativos exclusivos de la escala de la guía de diseño.
export const levels = [
    { label: 'Bajo', range: '1–4', max: 4, style: 'bg-success-soft text-success' },
    { label: 'Medio', range: '5–10', max: 10, style: 'bg-warning-soft text-warning' },
    { label: 'Alto', range: '11–16', max: 16, style: 'bg-orange-200 text-orange-950' },
    { label: 'Crítico', range: '17–25', max: 25, style: 'bg-rose-200 text-rose-950' },
].map(withBandMark)

export function validScale(scale: number) {
    return Number.isInteger(scale) && scale >= 2 && scale <= 100
}

export function validPoint(point: RiskPoint) {
    return validScale(point.scale) && [point.likelihood, point.impact].every(
        n => Number.isInteger(n) && n >= 1 && n <= point.scale,
    )
}

export function sameCell(point: RiskPoint, other?: RiskPoint | null) {
    return point.scale === other?.scale && point.likelihood === other.likelihood && point.impact === other.impact
}

export function score(point: RiskPoint) {
    return point.score ?? point.likelihood * point.impact
}

export function level(point: RiskPoint) {
    return point.scale === 5 ? levels.find(item => score(point) <= item.max) : undefined
}

export function axis(scale: number, coordinates: number[]) {
    if (scale <= 10) return Array.from({ length: scale }, (_, index) => index + 1)
    const ticks = [1, Math.round(scale / 4), Math.round(scale / 2), Math.round(3 * scale / 4), scale]
    return [...new Set([...ticks, ...coordinates])].sort((a, b) => a - b)
}

export function difference(residual: RiskPoint, projected: RiskPoint) {
    if (residual.scale !== projected.scale) return
    const delta = score(projected) - score(residual)
    if (delta === 0) return 'Coincide con el residual actual.'
    const points = Math.abs(delta) === 1 ? '1 punto' : Math.abs(delta) + ' puntos'
    return points + (delta > 0 ? ' más' : ' menos') + ' que el residual actual.'
}
