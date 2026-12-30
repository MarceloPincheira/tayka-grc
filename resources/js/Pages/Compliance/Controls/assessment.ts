import type { Cell, Controls } from '../types'

type Decision = Pick<Cell, 'applicable' | 'assignable' | 'reusable' | 'editable' | 'requestable' | 'owner_position_id' | 'period_until' |
    'implemented' | 'verified'> & {
    documents: Pick<Cell['documents'][number], 'available_today'>[]
    open_requests: Pick<Cell['open_requests'][number], 'id'>[]
}

export function controlActions(cell: Decision, { manage, today, filters }: Pick<Controls, 'manage' | 'today' | 'filters'>) {
    const open = cell.period_until >= today
    const assign = open && (manage || !!cell.assignable) && !cell.owner_position_id && (!filters.date || filters.date === today)
    const assess = open && cell.applicable && cell.editable
    const request = open && cell.applicable && cell.requestable
    const reuse = open && cell.applicable && (manage || !!cell.reusable)
    const needsEvidence = !cell.verified && (cell.implemented || !cell.documents.some(file => file.available_today))
    const firstRequest = request && !cell.open_requests.length && (needsEvidence || !assess)
    const primary = assign ? 'assign' : firstRequest ? 'request' : assess ? 'assess' : null
    return { primary, assess, request, reuse }
}

type Previous = Pick<Cell['history'][number],
    'current_level' | 'projected_level' | 'target_level' | 'projected_reason' | 'target_reason' |
    'justification' | 'version_id' | 'document_version_id'>

export function assessmentTitle(previous?: Pick<Previous, 'current_level'>) {
    return previous?.current_level != null ? 'Reevaluar madurez' : 'Nueva evaluación'
}

export function commonMeasures<T extends { applications: { decision_id: number }[] }>(measures: T[], decisions: number[]) {
    if (!decisions.length) return []
    return measures.filter(measure => {
        const linked = new Set(measure.applications.map(entry => entry.decision_id))
        return decisions.every(id => linked.has(id))
    })
}

export function assessmentDraft(previous: Previous | undefined, evidence: { id: number }[], policies: { id: number }[]) {
    return {
        detailed: previous?.projected_level != null,
        justification: previous?.justification ?? '',
        projected_reason: previous?.projected_reason ?? '',
        target_reason: previous?.target_reason ?? '',
        current_level: evidence.length ? previous?.current_level ?? '' : '',
        projected_level: evidence.length ? previous?.projected_level ?? '' : '',
        target_level: evidence.length ? previous?.target_level ?? '' : '',
        version_id: evidence.find(file => file.id === previous?.version_id)?.id ?? '',
        document_version_id: policies.find(file => file.id === previous?.document_version_id)?.id ?? '',
    }
}
