import type { Counts, RosterRow, Material, Question } from '../shared/training'
import type { Item, RegisterProps, Summary } from '../shared/types'

export type Entry = {
    id: number
    participant: string
    positions: string[]
    passed_at: string | null
    attended_at: string | null
    attendance_format: string | null
    read_at: string | null
    own: boolean
    overdue: boolean
    attempts: { id: number; score: number; passed: boolean; created_at: string; material_version: number; format: string | null }[]
}
export type Campaign = Summary & {
    objective: string
    starts_on: string
    due_on: string
    attendance_required: boolean
    minimum_score: number | null
    materials: Material[]
    quiz: Omit<Question, 'correct'>[]
    started: boolean
    new_people: number
    assignments: Entry[]
    counts?: Counts
}

type Progress = Pick<Entry, 'passed_at' | 'read_at' | 'attended_at'>
type Filters = { q: string; company: number | null; scope: 'all' | 'mine'; year?: number | null }
export type Program = RegisterProps<Campaign> & {
    areas: Item[]
    roster: RosterRow[]
    filters: Filters
    filterCompanies: Item[]
    hasPlan: boolean
    hasPersonal: boolean
    personal: Record<number, Progress>
    today: string
    totals?: Counts
    byCompany?: (Item & Counts)[]
    byCampaign?: Record<number, Counts>
}

export function campaignUrl(filters: Filters, page = 1, id?: number) {
    const query = new URLSearchParams()
    if (filters.q.trim()) query.set('q', filters.q.trim())
    if (filters.company) query.set('company', String(filters.company))
    if (filters.year) query.set('year', String(filters.year))
    if (filters.scope === 'mine') query.set('scope', 'mine')
    if (page > 1) query.set('page', String(page))
    if (id) query.set('id', String(id))
    return '/capacitacion' + (query.size ? '?' + query : '')
}

export function completion(count: number, total: number) {
    if (!total) return 0
    return count >= total ? 100 : Math.min(99, Math.round(100 * count / total))
}

export function courseState(course: Pick<Summary, 'starts_on' | 'due_on'>, today: string, own?: Progress) {
    if (own?.passed_at) return { label: 'Aprobada', tone: 'success' } as const
    if (course.starts_on && course.starts_on > today) return { label: 'Próxima', tone: 'info' } as const
    if (course.due_on && course.due_on < today) {
        return own ? { label: 'Fuera de plazo', tone: 'danger' } as const : { label: 'Plazo finalizado', tone: 'neutral' } as const
    }
    return own ? { label: 'Pendiente', tone: 'warning' } as const : { label: 'En curso', tone: 'info' } as const
}

type Evaluated = { attempts: Pick<Entry['attempts'][number], 'material_version' | 'passed'>[] }

export function passedEvaluation(course: Pick<Campaign, 'version'>, entry: Evaluated) {
    return entry.attempts.some(a => a.material_version === course.version && a.passed)
}

export function learningTask(
    course: Pick<Campaign, 'started' | 'version' | 'minimum_score' | 'attendance_required'> & { quiz: unknown[] },
    entry: Pick<Entry, 'passed_at' | 'attended_at'> & Evaluated,
) {
    if (entry.passed_at) return 'certificate'
    if (!course.started) return 'upcoming'
    if (course.minimum_score !== null && !passedEvaluation(course, entry)) {
        if (!course.quiz.length) return 'external'
        return entry.attempts.some(a => a.material_version === course.version) ? 'retry' : 'quiz'
    }
    if (course.attendance_required && !entry.attended_at) return 'attendance'
    return 'pending'
}

export const answered = (values: (number | undefined)[]) => values.filter(value => value !== undefined).length
