import type { Cell } from './types'

type Previous = Pick<Cell['history'][number],
    'current_level' | 'target_level' | 'measure' | 'justification' | 'version_id' | 'document_version_id'>

export function assessmentDraft(previous: Previous | undefined, evidence: { id: number }[], policies: { id: number }[]) {
    return {
        measure: previous?.measure ?? '',
        justification: previous?.justification ?? '',
        current_level: evidence.length ? previous?.current_level ?? '' : '',
        target_level: evidence.length ? previous?.target_level ?? '' : '',
        version_id: evidence.find(file => file.id === previous?.version_id)?.id ?? '',
        document_version_id: policies.find(file => file.id === previous?.document_version_id)?.id ?? '',
    }
}
