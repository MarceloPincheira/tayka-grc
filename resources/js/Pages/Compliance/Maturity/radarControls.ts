import { gapAverages } from './maturityGap'

export const radarMinimum = 5
export const radarLimit = 10
const radarDefault = 6

export type RadarObservation = {
    key: string | number
    code: string
    name: string
    current: number
    projected: number | null
    target: number
    framework?: string
}

const controlOrder = new Intl.Collator('es', { numeric: true })

export function radarControls(points: RadarObservation[]) {
    const groups = new Map<RadarObservation['key'], RadarObservation[]>()
    for (const point of points) {
        const group = groups.get(point.key) ?? []
        group.push(point)
        groups.set(point.key, group)
    }
    return [...groups.values()].map(rows => {
        const first = rows[0]
        const observations = rows.map(row => ({ ...row, gap: row.target - row.current }))
        const values = gapAverages(observations)
        const meanGap = observations.reduce((sum, row) => sum + row.gap, 0) / observations.length
        return { ...first, ...values, current: values.current!, target: values.target!, gap: values.gap!, meanGap }
    }).sort((a, b) => b.meanGap - a.meanGap || controlOrder.compare(a.code, b.code) || controlOrder.compare(a.name, b.name))
}

export function radarSelection<T extends { key: RadarObservation['key'] }>(controls: T[], selected: RadarObservation['key'][] | null) {
    const byKey = new Map(controls.map(control => [control.key, control]))
    const matches = [...new Set(selected)].flatMap(key => {
        const control = byKey.get(key)
        return control ? [control] : []
    })
    return matches.length >= radarMinimum
        ? matches.slice(0, radarLimit)
        : controls.slice(0, radarDefault)
}
