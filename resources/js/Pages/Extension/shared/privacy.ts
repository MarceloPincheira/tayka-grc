import type { Item, Summary, Revision } from './types'
type Party = Item & { role: string; starts_on: string; ends_on: string | null }
type Assessment = Revision & {
    owner_position_id: number
    risks: string
    measures: string
    residual: string
    decision: string
    reason: string
}
type Version = Revision & {
    subjects: string
    categories: string[]
    parties: Party[]
    purposes: { purpose: string; basis: string }[]
    assessments: Assessment[]
}
type Retention = {
    id: number
    version: number
    category: string
    starts_on: string
    due_on: string
    disposition: string
    completed_at: string | null
    pending: boolean
    decisions: {
        id: number
        author_id: number
        decision: string
        reason: string
        previous_due_on: string
        due_on: string | null
        created_at: string
    }[]
}
type Request = {
    id: number
    reference: string
    right: string
    received_on: string
    due_on: string
    owner_position_id: number
    delivered_on: string | null
    resolution: string | null
    reason: string | null
    overdue: boolean
    respond: boolean
    activities: Item[]
    file: boolean
}
type Incident = Item & {
    incident_id: number
    categories: string[]
    impact: string
    measures: string
    notification: string
    reason: string
    activities: Item[]
    file: boolean
}
export type Activity = Summary & {
    versions: Version[]
    retentions: Retention[]
    cases?: boolean
    requests?: Request[]
    selectedCase?: number
    incidents?: Incident[]
    activities?: Item[]
    incidentActivities?: Item[]
    origins?: Item[]
    positions?: Item[]
}
