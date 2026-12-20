import type { Cell } from './types'

type Previous = Pick<Cell['history'][number],
    'current_level' | 'projected_level' | 'target_level' | 'projected_reason' | 'target_reason' |
    'measure' | 'justification' | 'version_id' | 'document_version_id'>

export function assessmentDraft(previous: Previous | undefined, evidence: { id: number }[], policies: { id: number }[]) {
    return {
        measure: previous?.measure ?? '',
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
