import type { Edge } from './impact'

export type Option = { id: number; name: string }
export type Origin = {
    name: string
    company_id: number | null
    url: string
    owner?: string
    expired?: string
    verified?: boolean
    group?: boolean | null
    canManage?: boolean
    due?: string
}
export type Event = {
    kind: string
    author: string
    date: string
    version?: number
    action?: number
    next?: string
    reason: string
    result?: string
    criterion?: string
    confirmed?: string
    causes?: { question: string; answer: string }[]
    escalate?: boolean
    recipient?: number
}
export type Failure = {
    can?: Record<string, boolean>
    id: number
    name: string
    date: string
    period: string
    control: string
    version?: number
    action_id?: number
    steps: string[]
    state: string
    company_id: number
    editable: boolean
    events: Event[]
}
export type Lesson = {
    responsible?: string | null
    id: number
    origin: string
    company: number
    action: number
    prior?: number
    cause: string
    result: string
    recommendation: string
    author: string
}
export type Reviews = {
    services: (Option & {
        company_id: number
        active: boolean
        editable: boolean
        next: string
        owner: number
        events: Event[]
    })[]
    exceptions: (Option & {
        company_id: number
        conditions: string
        compensation: string
        limits: string
        expires_on: string
        review_on: string
        control: string | null
        owner: string
        review: boolean
        documents: { id: number; title: string }[]
    })[]
    overdue: (Option & { due_on: string; events: Event[] })[]
    decisions: (Option & { company: number })[]
    recipients: Option[]
    campaigns: (Option & {
        next_on: string
        items: {
            grant_id: number
            user_id: number
            officer: boolean
            committee_id: number | null
            proposal: string | null
            remaining: number[]
            name: string
            decision: string | null
            checked_at?: string
            reason?: string
            decided_at?: string
            decided_by?: number
            snapshot: {
                label?: string
                permissions?: string[]
                scope_type?: string | null
                resource: string
                action: string
                resource_id: number | null
                company_id: number | null
                starts_at: string
                ends_at: string | null
            }
        }[]
    })[]
}
export type Operations = Reviews & {
    nodes: Record<string, Origin>
    edges: Edge[]
    companies: Option[]
    officer: boolean
    failures: Failure[]
    lessons: Lesson[]
    positions: Option[]
    proofs: Record<number, Option[]>
    suggestions: {
        id: number
        question: string
        text: string
        form: number
        sources: { id: number; type: string; version: string }[]
    }[]
}
export const states: Record<string, string> = {
    executed: 'Por verificar',
    effective: 'Eficaz',
    reopened: 'Reabierta',
    pending: 'Pendiente',
    escalation: 'Gestión de atraso',
    supplier: 'Reevaluación',
    cause: 'Causa raíz',
    revoke: 'Revocar',
    change: 'Modificar',
    keep: 'Mantener',
}
