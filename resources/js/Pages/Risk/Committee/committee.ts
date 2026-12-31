import type { LinkedAction, Option, Resolution, Snapshot } from '../models'

export interface Rule { quorum: number; majority: number }
export interface Topic extends Resolution, Rule {
    details: string; origin_type: string; origin_id: number; meeting_id: number | null
    can_vote: boolean; urgent: boolean; deadline?: string; electorate?: number[]
    votes?: { user_id: number; vote: string; created_at: string }[]
    current?: Snapshot; actions?: LinkedAction[]
}
export interface Meeting extends Option { starts_at: string }
export interface Minute {
    id: number; meeting_id: number; version: number; attendees: number[]; signers: number[]
    agreements: Topic[]; deliberations: string; official_at?: string
    signatures: {user_id: number; reviewed_at: string; signed_at?: string}[]
    amendments: {id: number; user_id: number; correction: string; created_at: string}[]
}
export interface Report {
    id: number; delegate_id: number; from: string; until: string
    events: { event: string; object_type: string; object_id: string; created_at: string }[]
    pending: LinkedAction[]
}
export interface Committee {
    officer: boolean; member: boolean; actor: number; members: number[]; users: Option[]; officers: number[]
    types: string[]; rules: Record<string, Rule>; currentTime: string; resources: string[]
    meetings: Meeting[]; topics: Topic[]; minutes: Minute[]; reports: Report[]
    origins: Record<string, Option[]> & { action?: LinkedAction[] }
    delegations: { id: number; delegate_id: number; starts_at: string; ends_at: string; permissions: string[]; approved_at?: string; revoked_at?: string }[]
}

export function committeeRule(origin: string) {
    return origin === 'access_review' ? 'privilege' : origin
}

export function committeeSection(hash: string, topics: Pick<Topic, 'id' | 'resolved_at'>[]) {
    if (hash === '#informes' || hash === '#suplencias') return 'suplencias'
    if (hash === '#sesiones') return 'sesiones'
    if (hash === '#decisiones') return 'decisiones'
    const topic = topics.find(item => hash === '#asunto-' + item.id)
    return topic?.resolved_at ? 'decisiones' : 'agenda'
}

export const signature = (minute: Pick<Minute, 'signatures'>, id: number) => minute.signatures.find(s => s.user_id === id)

export function minuteTask(minute: Pick<Minute, 'official_at' | 'signers' | 'signatures'>, committee: Pick<Committee, 'member' | 'actor' | 'officer'>) {
    if (minute.official_at) return
    if (committee.member && minute.signers.includes(committee.actor)) {
        const own = signature(minute, committee.actor)
        if (!own?.signed_at) return own ? 'Firmar acta' : 'Revisar acta'
    }
    if (committee.officer && minute.signers.every(id => signature(minute, id)?.signed_at)) return 'Oficializar acta'
}
