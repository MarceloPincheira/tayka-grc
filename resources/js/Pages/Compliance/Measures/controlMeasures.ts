import type { Period } from '../types'

export type Result = 'pass' | 'fail'
export type MeasureRun = {
    id: number; author: string; performed_on: string; results: Result[]; version_id: number | null
    notes: string; approved: boolean | null; reviewer: string | null; reviewed_on: string | null
    comment: string | null; can_review: boolean
}
export type MeasureApplication = { decision_id: number; next_due_on: string; runs: MeasureRun[] }
export type ControlMeasure = {
    id: number; name: string; owner: string; owner_position_id: number | null; editable: boolean; procedure: string; steps: string[]
    interval_days: number; first_due_on: string; applications: MeasureApplication[]
}

export const stepsFromText = (text: string) => text.split(/\r?\n/).map(line => line.trim()).filter(Boolean)

export const resultLabel = (results: Result[]) =>
    !results.length ? 'Sin evaluar' : results.includes('fail') ? 'No conforme' : 'Conforme'

export const nextReview = (applications: { next_due_on: string }[]) =>
    applications.map(a => a.next_due_on).sort()[0]

export const availableForTest = (file: Period & { available_today: boolean }, date: string) =>
    file.available_today && file.period_from <= date && date <= file.period_until
