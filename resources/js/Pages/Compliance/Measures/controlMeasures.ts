import type { Cell, Controls, Period } from '../types'

export type Result = 'pass' | 'fail'
export type MeasureRun = {
    id: number; author: string; performed_on: string; results: Result[]; version_id: number | null
    notes: string; approved: boolean | null; reviewer: string | null; reviewed_on: string | null
    comment: string | null; can_review: boolean
}
export type MeasureApplication = { decision_id: number; linked_on: string | null; next_due_on: string; runs: MeasureRun[] }
export type ControlMeasure = {
    id: number; name: string; owner: string; owner_position_id: number | null; editable: boolean; procedure: string; steps: string[]
    interval_days: number; first_due_on: string; applications: MeasureApplication[]
}
export type MeasureTask = { mode: 'create' | 'link' } | { mode: 'edit' | 'run'; measure: ControlMeasure }

export function measuresForControl(measures: ControlMeasure[], decision: number) {
    return measures.flatMap(measure => {
        const application = measure.applications.find(item => item.decision_id === decision)
        if (!application) return []
        const runs = [...application.runs].sort((a, b) => b.performed_on.localeCompare(a.performed_on) || b.id - a.id)
        return [{ measure, application: { ...application, runs }, latest: runs.at(0) }]
    })
}

export function linkOptions<T extends { id: number }>(options: T[], measures: ControlMeasure[], decision: number) {
    const linked = new Set(measures.filter(m => m.applications.some(a => a.decision_id === decision)).map(m => m.id))
    return options.filter(option => !linked.has(option.id))
}

export function measureActions(cell: Period & Pick<Cell, 'applicable' | 'editable' | 'testable'>,
    { today, filters, manage }: Pick<Controls, 'today' | 'filters' | 'manage'>) {
    const active = cell.applicable && (!filters.date || filters.date === today)
        && cell.period_from <= today && today <= cell.period_until
    return { manage: active && manage, execute: active && (cell.testable ?? cell.editable) }
}

export function executionWindow(cell: Period & { documents: (Period & { available_today: boolean })[] },
    today: string, linked: string | null) {
    const from = linked && linked > cell.period_from ? linked : cell.period_from
    const available = cell.documents.some(file => file.available_today && file.period_until >= from && file.period_from <= today)
    return { from, available }
}

export const stepsFromText = (text: string) => text.split(/\r?\n/).map(line => line.trim()).filter(Boolean)

export const resultLabel = (results: Result[]) =>
    !results.length ? 'Sin evaluar' : results.includes('fail') ? 'No conforme' : 'Conforme'

export const reviewLabel = (approved: boolean | null) =>
    approved === null ? 'Por revisar' : approved ? 'Registro aprobado' : 'Registro rechazado'

export const nextReview = (applications: { next_due_on: string }[]) =>
    applications.map(a => a.next_due_on).sort()[0]

export const availableForTest = (file: Period & { available_today: boolean }, date: string) =>
    file.available_today && file.period_from <= date && date <= file.period_until
